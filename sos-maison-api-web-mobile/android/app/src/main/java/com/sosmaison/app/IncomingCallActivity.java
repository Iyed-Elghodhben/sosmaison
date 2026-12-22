package com.sosmaison.app;

import android.app.Activity;
import android.app.KeyguardManager;
import android.content.Intent;
import android.graphics.Color;
import android.os.Build;
import android.os.Bundle;
import android.view.Gravity;
import android.view.WindowManager;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.TextView;

/**
 * Full-screen incoming-call UI, launched via a full-screen-intent
 * notification (see IncomingCallPlugin) so it can appear over the lock
 * screen like a native phone call — Capacitor's local-notifications plugin
 * has no equivalent, hence this small bit of native code. Plain Activity
 * (not AppCompatActivity): it only uses stock widgets, and the app's launch
 * theme isn't an AppCompat descendant, which AppCompatActivity requires.
 */
public class IncomingCallActivity extends Activity {

    public static final String EXTRA_MISSION_ID = "missionId";
    public static final String EXTRA_ARTISAN_ID = "artisanId";
    public static final String EXTRA_VIDEO = "video";
    public static final String ACTION_ACCEPT = "com.sosmaison.app.ACTION_ACCEPT_CALL";
    public static final String ACTION_DECLINE = "com.sosmaison.app.ACTION_DECLINE_CALL";

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        showOverLockScreen();

        final int missionId = getIntent().getIntExtra(EXTRA_MISSION_ID, -1);

        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setGravity(Gravity.CENTER);
        root.setBackgroundColor(Color.parseColor("#1F2937"));
        int pad = dp(32);
        root.setPadding(pad, pad, pad, pad);

        TextView title = new TextView(this);
        title.setText(getIntent().getBooleanExtra(EXTRA_VIDEO, false) ? "Appel vidéo entrant" : "Appel entrant");
        title.setTextColor(Color.WHITE);
        title.setTextSize(26);
        title.setGravity(Gravity.CENTER);

        TextView subtitle = new TextView(this);
        subtitle.setText("SOSMaison");
        subtitle.setTextColor(Color.parseColor("#9CA3AF"));
        subtitle.setTextSize(16);
        subtitle.setGravity(Gravity.CENTER);
        subtitle.setPadding(0, dp(12), 0, dp(80));

        LinearLayout buttonsRow = new LinearLayout(this);
        buttonsRow.setOrientation(LinearLayout.HORIZONTAL);
        buttonsRow.setGravity(Gravity.CENTER);

        Button decline = new Button(this);
        decline.setText("Refuser");
        decline.setBackgroundColor(Color.parseColor("#DC2626"));
        decline.setTextColor(Color.WHITE);
        LinearLayout.LayoutParams declineParams = new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1);
        declineParams.setMargins(dp(8), 0, dp(8), 0);
        decline.setLayoutParams(declineParams);
        decline.setOnClickListener(v -> finishWithAction(ACTION_DECLINE, missionId));

        Button accept = new Button(this);
        accept.setText("Accepter");
        accept.setBackgroundColor(Color.parseColor("#16A34A"));
        accept.setTextColor(Color.WHITE);
        LinearLayout.LayoutParams acceptParams = new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1);
        acceptParams.setMargins(dp(8), 0, dp(8), 0);
        accept.setLayoutParams(acceptParams);
        accept.setOnClickListener(v -> finishWithAction(ACTION_ACCEPT, missionId));

        buttonsRow.addView(decline);
        buttonsRow.addView(accept);

        root.addView(title);
        root.addView(subtitle);
        root.addView(buttonsRow);

        setContentView(root);
    }

    private void showOverLockScreen() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O_MR1) {
            setShowWhenLocked(true);
            setTurnScreenOn(true);
            KeyguardManager km = (KeyguardManager) getSystemService(KEYGUARD_SERVICE);
            if (km != null) km.requestDismissKeyguard(this, null);
        } else {
            getWindow().addFlags(
                WindowManager.LayoutParams.FLAG_SHOW_WHEN_LOCKED
                    | WindowManager.LayoutParams.FLAG_TURN_SCREEN_ON
                    | WindowManager.LayoutParams.FLAG_DISMISS_KEYGUARD
                    | WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON
            );
        }
    }

    private void finishWithAction(String action, int missionId) {
        Intent intent = new Intent(this, MainActivity.class);
        intent.setAction(action);
        intent.putExtra(EXTRA_MISSION_ID, missionId);
        intent.putExtra(EXTRA_ARTISAN_ID, getIntent().getIntExtra(EXTRA_ARTISAN_ID, -1));
        intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
        startActivity(intent);
        finish();
    }

    private int dp(int value) {
        float density = getResources().getDisplayMetrics().density;
        return Math.round(value * density);
    }
}
