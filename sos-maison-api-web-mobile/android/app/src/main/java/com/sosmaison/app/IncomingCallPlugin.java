package com.sosmaison.app;

import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.Context;
import android.content.Intent;
import android.os.Build;
import androidx.core.app.NotificationCompat;
import com.getcapacitor.JSObject;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;

/**
 * Shows/cancels a full-screen-intent notification for incoming calls, so
 * the call UI can appear over the lock screen like a native phone call.
 * @capacitor/local-notifications has no fullScreenIntent support, hence
 * this small custom plugin instead.
 */
@CapacitorPlugin(name = "IncomingCall")
public class IncomingCallPlugin extends Plugin {

    private static final String CHANNEL_ID = "incoming_calls";

    @PluginMethod
    public void show(PluginCall call) {
        Integer missionId = call.getInt("missionId");
        if (missionId == null) {
            call.reject("missionId is required");
            return;
        }

        Integer artisanId = call.getInt("artisanId", -1);
        boolean video = Boolean.TRUE.equals(call.getBoolean("video", false));

        Context ctx = getContext();
        createChannelIfNeeded(ctx);

        Intent fullScreenIntent = new Intent(ctx, IncomingCallActivity.class);
        fullScreenIntent.putExtra(IncomingCallActivity.EXTRA_MISSION_ID, missionId);
        fullScreenIntent.putExtra(IncomingCallActivity.EXTRA_ARTISAN_ID, artisanId);
        fullScreenIntent.putExtra(IncomingCallActivity.EXTRA_VIDEO, video);
        fullScreenIntent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);

        PendingIntent fullScreenPendingIntent = PendingIntent.getActivity(
            ctx,
            missionId,
            fullScreenIntent,
            PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE
        );

        NotificationCompat.Builder builder = new NotificationCompat.Builder(ctx, CHANNEL_ID)
            .setSmallIcon(ctx.getApplicationInfo().icon)
            .setContentTitle(video ? "Appel vidéo entrant" : "Appel entrant")
            .setContentText("SOSMaison — appuyez pour répondre")
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setCategory(NotificationCompat.CATEGORY_CALL)
            .setFullScreenIntent(fullScreenPendingIntent, true)
            .setContentIntent(fullScreenPendingIntent)
            .setAutoCancel(true)
            .setOngoing(true);

        NotificationManager nm = (NotificationManager) ctx.getSystemService(Context.NOTIFICATION_SERVICE);
        if (nm != null) nm.notify(notificationId(missionId), builder.build());

        call.resolve();
    }

    @PluginMethod
    public void cancel(PluginCall call) {
        Integer missionId = call.getInt("missionId");
        if (missionId == null) {
            call.reject("missionId is required");
            return;
        }
        NotificationManager nm = (NotificationManager) getContext().getSystemService(Context.NOTIFICATION_SERVICE);
        if (nm != null) nm.cancel(notificationId(missionId));
        call.resolve();
    }

    /** Called by MainActivity when the user taps Accepter/Refuser on the full-screen Activity. */
    public void notifyAction(JSObject data) {
        // retainUntilConsumed: on a cold-ish start the JS listener may attach
        // a beat after this fires (WebView still loading) — don't lose it.
        notifyListeners("incomingCallAction", data, true);
    }

    private int notificationId(int missionId) {
        return 900000 + missionId;
    }

    private void createChannelIfNeeded(Context ctx) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            NotificationManager nm = (NotificationManager) ctx.getSystemService(Context.NOTIFICATION_SERVICE);
            if (nm != null && nm.getNotificationChannel(CHANNEL_ID) == null) {
                NotificationChannel channel = new NotificationChannel(
                    CHANNEL_ID,
                    "Appels entrants",
                    NotificationManager.IMPORTANCE_HIGH
                );
                channel.setDescription("Notifications d'appel entrant SOSMaison");
                nm.createNotificationChannel(channel);
            }
        }
    }
}
