package com.sosmaison.app;

import android.content.Intent;
import android.os.Bundle;
import com.getcapacitor.BridgeActivity;
import com.getcapacitor.JSObject;
import com.getcapacitor.PluginHandle;

public class MainActivity extends BridgeActivity {

    @Override
    public void onCreate(Bundle savedInstanceState) {
        registerPlugin(BatteryOptimizationPlugin.class);
        registerPlugin(IncomingCallPlugin.class);
        super.onCreate(savedInstanceState);
        handleIncomingCallIntent(getIntent());
    }

    @Override
    public void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        handleIncomingCallIntent(intent);
    }

    private void handleIncomingCallIntent(Intent intent) {
        if (intent == null || intent.getAction() == null) return;
        String action = intent.getAction();
        boolean isAccept = IncomingCallActivity.ACTION_ACCEPT.equals(action);
        boolean isDecline = IncomingCallActivity.ACTION_DECLINE.equals(action);
        if (!isAccept && !isDecline) return;

        int missionId = intent.getIntExtra(IncomingCallActivity.EXTRA_MISSION_ID, -1);
        JSObject data = new JSObject();
        data.put("missionId", missionId);
        data.put("artisanId", intent.getIntExtra(IncomingCallActivity.EXTRA_ARTISAN_ID, -1));
        data.put("accept", isAccept);

        PluginHandle handle = getBridge().getPlugin("IncomingCall");
        if (handle != null) {
            ((IncomingCallPlugin) handle.getInstance()).notifyAction(data);
        }

        // Clear the action so rotation/config changes don't re-fire it.
        intent.setAction(null);
    }
}
