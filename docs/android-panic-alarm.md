# Alarm Panic Button native Android (Capacitor)

Tujuan: saat panic button ditekan, HP penerima (Kepsek/Koordinator/TU) membunyikan sirine keras walau app ditutup, HP mode senyap/getar, dan layar terkunci. Berhenti hanya setelah user menekan Konfirmasi di app.

Server sudah siap (branch `redesign-mobile-first`):
- Push panic punya data: `urgent=1`, `alert_id`, `title`, `body`, `url`.
- Flag `.env` `FCM_PANIC_DATA_ONLY=true` mengirim panic sebagai pesan data-only (tanpa blok `notification`) supaya `FirebaseMessagingService` APK selalu jalan. JANGAN aktifkan sebelum APK baru terpasang di semua HP penerima.
- Server kirim ulang push tiap menit ke penerima yang belum konfirmasi.
- Web (`layouts/app.blade.php`) memanggil `Capacitor.Plugins.PanicAlarm.stop()` saat konfirmasi / tidak ada alarm aktif.

Ganti `<APP_ID>` dengan package id di `capacitor.config` (appId). Path Java: `android/app/src/main/java/<APP_ID dengan slash>/`.

## 1. AndroidManifest.xml

Tambah di `<manifest>`:
```xml
<uses-permission android:name="android.permission.POST_NOTIFICATIONS"/>
<uses-permission android:name="android.permission.USE_FULL_SCREEN_INTENT"/>
<uses-permission android:name="android.permission.FOREGROUND_SERVICE"/>
<uses-permission android:name="android.permission.FOREGROUND_SERVICE_MEDIA_PLAYBACK"/>
<uses-permission android:name="android.permission.WAKE_LOCK"/>
<uses-permission android:name="android.permission.VIBRATE"/>
<uses-permission android:name="android.permission.REQUEST_IGNORE_BATTERY_OPTIMIZATIONS"/>
```
Di `<application>`:
```xml
<service android:name=".PanicMessagingService" android:exported="false">
    <intent-filter android:priority="100">
        <action android:name="com.google.firebase.MESSAGING_EVENT"/>
    </intent-filter>
</service>
<service android:name=".PanicAlarmService" android:exported="false"
         android:foregroundServiceType="mediaPlayback"/>
```
Di `<activity android:name=".MainActivity">` tambah `android:showWhenLocked="true" android:turnScreenOn="true" android:launchMode="singleTask"`.

## 2. Suara sirine
Taruh file sirine (mp3/ogg, 10-30 detik, bisa loop) di `android/app/src/main/res/raw/panic_siren.mp3`.

## 3. PanicMessagingService.java
```java
package <APP_ID>;

import androidx.core.content.ContextCompat;
import android.content.Intent;
import com.capacitorjs.plugins.pushnotifications.PushNotificationsPlugin;
import com.google.firebase.messaging.FirebaseMessagingService;
import com.google.firebase.messaging.RemoteMessage;
import java.util.Map;

public class PanicMessagingService extends FirebaseMessagingService {
    @Override
    public void onMessageReceived(RemoteMessage m) {
        Map<String, String> d = m.getData();
        if ("1".equals(d.get("urgent"))) {
            Intent i = new Intent(this, PanicAlarmService.class)
                .putExtra("alert_id", d.get("alert_id"))
                .putExtra("title", d.get("title"))
                .putExtra("body", d.get("body"))
                .putExtra("url", d.get("url"));
            ContextCompat.startForegroundService(this, i);
        } else {
            PushNotificationsPlugin.sendRemoteMessage(m);
        }
    }

    @Override
    public void onNewToken(String token) {
        PushNotificationsPlugin.onNewToken(token);
    }
}
```
Catatan: pastikan `PushNotificationsPlugin.sendRemoteMessage` dan `onNewToken` ada di versi plugin terpasang. Kalau tidak ada, cek `MessagingService` bawaan plugin dan teruskan pesan non-urgent dengan cara setara.

## 4. PanicAlarmService.java
```java
package <APP_ID>;

import android.app.*;
import android.content.*;
import android.media.*;
import android.net.Uri;
import android.os.*;
import androidx.core.app.NotificationCompat;

public class PanicAlarmService extends Service {
    static final String CH = "panic_alarm_v2";
    static final int NID = 7001;
    static final String ACTION_STOP = "<APP_ID>.PANIC_STOP";
    private MediaPlayer mp;
    private Vibrator vib;
    private PowerManager.WakeLock wl;
    private String alertId;
    private final Handler h = new Handler(Looper.getMainLooper());
    private final Runnable safety = this::stopAlarm; // pengaman 12 jam

    @Override public IBinder onBind(Intent i) { return null; }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        if (intent != null && ACTION_STOP.equals(intent.getAction())) { stopAlarm(); return START_NOT_STICKY; }
        String id = intent != null ? intent.getStringExtra("alert_id") : null;
        String title = intent != null && intent.getStringExtra("title") != null ? intent.getStringExtra("title") : "DARURAT: PANIC BUTTON";
        String body = intent != null && intent.getStringExtra("body") != null ? intent.getStringExtra("body") : "Segera buka app dan konfirmasi!";
        String url = intent != null ? intent.getStringExtra("url") : null;

        createChannel();
        Intent open = new Intent(this, MainActivity.class)
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP | Intent.FLAG_ACTIVITY_CLEAR_TOP)
            .putExtra("panic_url", url);
        PendingIntent pi = PendingIntent.getActivity(this, 0, open, PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);

        Notification n = new NotificationCompat.Builder(this, CH)
            .setSmallIcon(android.R.drawable.ic_dialog_alert)
            .setContentTitle(title).setContentText(body)
            .setStyle(new NotificationCompat.BigTextStyle().bigText(body))
            .setPriority(NotificationCompat.PRIORITY_MAX)
            .setCategory(NotificationCompat.CATEGORY_ALARM)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .setOngoing(true).setAutoCancel(false)
            .setContentIntent(pi)
            .setFullScreenIntent(pi, true)
            .addAction(0, "KONFIRMASI", pi)
            .build();

        if (Build.VERSION.SDK_INT >= 29) {
            startForeground(NID, n, android.content.pm.ServiceInfo.FOREGROUND_SERVICE_TYPE_MEDIA_PLAYBACK);
        } else {
            startForeground(NID, n);
        }

        // Alarm baru dengan id sama sudah berbunyi: tidak perlu mulai ulang
        if (mp == null || (id != null && !id.equals(alertId))) {
            alertId = id;
            startSiren();
        }
        h.removeCallbacks(safety);
        h.postDelayed(safety, 12L * 60 * 60 * 1000);
        return START_STICKY;
    }

    private void startSiren() {
        releasePlayer();
        PowerManager pm = (PowerManager) getSystemService(POWER_SERVICE);
        if (wl == null) { wl = pm.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "siap:panic"); }
        if (!wl.isHeld()) wl.acquire(12L * 60 * 60 * 1000);

        // Stream ALARM tetap bunyi di mode senyap/getar; set ke maksimum
        AudioManager am = (AudioManager) getSystemService(AUDIO_SERVICE);
        am.setStreamVolume(AudioManager.STREAM_ALARM, am.getStreamMaxVolume(AudioManager.STREAM_ALARM), 0);

        try {
            mp = new MediaPlayer();
            mp.setAudioAttributes(new AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_ALARM)
                .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION).build());
            mp.setDataSource(this, Uri.parse("android.resource://" + getPackageName() + "/raw/panic_siren"));
            mp.setLooping(true);
            mp.prepare();
            mp.start();
        } catch (Exception e) { e.printStackTrace(); }

        vib = (Vibrator) getSystemService(VIBRATOR_SERVICE);
        long[] pattern = {0, 700, 250, 700, 250, 700, 600};
        if (Build.VERSION.SDK_INT >= 26) {
            vib.vibrate(VibrationEffect.createWaveform(pattern, 0),
                new AudioAttributes.Builder().setUsage(AudioAttributes.USAGE_ALARM).build());
        } else { vib.vibrate(pattern, 0); }
    }

    private void createChannel() {
        if (Build.VERSION.SDK_INT < 26) return;
        NotificationManager nm = getSystemService(NotificationManager.class);
        if (nm.getNotificationChannel(CH) != null) return;
        NotificationChannel c = new NotificationChannel(CH, "Alarm Darurat", NotificationManager.IMPORTANCE_HIGH);
        c.setSound(null, null); // sirine diputar sendiri oleh MediaPlayer
        c.setBypassDnd(true);   // efektif bila user beri akses Jangan Ganggu
        c.setLockscreenVisibility(Notification.VISIBILITY_PUBLIC);
        c.enableVibration(false);
        nm.createNotificationChannel(c);
    }

    private void releasePlayer() {
        if (mp != null) { try { mp.stop(); } catch (Exception ignored) {} mp.release(); mp = null; }
        if (vib != null) vib.cancel();
    }

    private void stopAlarm() {
        h.removeCallbacks(safety);
        releasePlayer();
        if (wl != null && wl.isHeld()) wl.release();
        stopForeground(true);
        stopSelf();
    }

    @Override public void onDestroy() { releasePlayer(); super.onDestroy(); }
}
```

## 5. PanicAlarmPlugin.java (jembatan JS)
```java
package <APP_ID>;

import android.app.NotificationManager;
import android.content.Intent;
import android.net.Uri;
import android.os.Build;
import android.os.PowerManager;
import android.provider.Settings;
import com.getcapacitor.*;
import com.getcapacitor.annotation.CapacitorPlugin;

@CapacitorPlugin(name = "PanicAlarm")
public class PanicAlarmPlugin extends Plugin {
    @PluginMethod
    public void stop(PluginCall call) {
        Intent i = new Intent(getContext(), PanicAlarmService.class).setAction(PanicAlarmService.ACTION_STOP);
        getContext().startService(i);
        call.resolve();
    }

    @PluginMethod
    public void status(PluginCall call) {
        NotificationManager nm = getContext().getSystemService(NotificationManager.class);
        PowerManager pm = (PowerManager) getContext().getSystemService(android.content.Context.POWER_SERVICE);
        JSObject r = new JSObject();
        r.put("dnd", nm.isNotificationPolicyAccessGranted());
        r.put("fullScreen", Build.VERSION.SDK_INT < 34 || nm.canUseFullScreenIntent());
        r.put("battery", pm.isIgnoringBatteryOptimizations(getContext().getPackageName()));
        call.resolve(r);
    }

    // type: "dnd" | "fullScreen" | "battery"
    @PluginMethod
    public void openSettings(PluginCall call) {
        String t = call.getString("type", "");
        String pkg = getContext().getPackageName();
        Intent i;
        if ("dnd".equals(t)) i = new Intent(Settings.ACTION_NOTIFICATION_POLICY_ACCESS_SETTINGS);
        else if ("fullScreen".equals(t) && Build.VERSION.SDK_INT >= 34)
            i = new Intent(Settings.ACTION_MANAGE_APP_USE_FULL_SCREEN_INTENT, Uri.parse("package:" + pkg));
        else i = new Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, Uri.parse("package:" + pkg));
        i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        getContext().startActivity(i);
        call.resolve();
    }
}
```

## 6. MainActivity.java
```java
package <APP_ID>;

import android.os.Bundle;
import com.getcapacitor.BridgeActivity;

public class MainActivity extends BridgeActivity {
    @Override
    public void onCreate(Bundle savedInstanceState) {
        registerPlugin(PanicAlarmPlugin.class); // sebelum super.onCreate
        super.onCreate(savedInstanceState);
        if (android.os.Build.VERSION.SDK_INT >= 27) { setShowWhenLocked(true); setTurnScreenOn(true); }
    }
}
```
(Pertahankan isi lain MainActivity bila ada.)

## 7. Build & pasang
1. `npx cap sync android`, build APK, pasang di semua HP penerima.
2. Di tiap HP: beri izin Notifikasi; buka Setelan app > Notifikasi > "Alarm Darurat"; set Baterai = Tidak dibatasi (Xiaomi/Oppo/Vivo/Samsung: aktifkan juga Autostart / izinkan latar belakang). Android 14+: aktifkan "Notifikasi layar penuh". Opsional: izinkan akses Jangan Ganggu.
3. Setelah APK baru terpasang, kabari server: set `FCM_PANIC_DATA_ONLY=true` di `.env` VPS lalu `config:cache`.

## 8. Uji
- App ditutup (swipe), HP mode senyap dan layar terkunci: panic ditekan satpam, HP penerima harus bunyi sirine dan layar menyala.
- Tekan KONFIRMASI di app: sirine berhenti di HP itu. Alarm server selesai setelah Kepsek dan Koordinator sama-sama konfirmasi.
- iPhone: tidak didukung (butuh Apple Critical Alerts).
