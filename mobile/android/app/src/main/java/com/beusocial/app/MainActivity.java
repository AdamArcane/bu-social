package com.beusocial.app;

import android.content.Intent;
import android.net.Uri;
import android.os.Bundle;
import androidx.activity.EdgeToEdge;
import com.getcapacitor.BridgeActivity;

public class MainActivity extends BridgeActivity {

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        EdgeToEdge.enable(this);
        openSharedText(getIntent());
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        openSharedText(intent);
    }

    /** Text or a link shared from another app opens the composer on the site with it filled in. */
    private void openSharedText(Intent intent) {
        if (intent == null || !Intent.ACTION_SEND.equals(intent.getAction())) {
            return;
        }

        String text = intent.getStringExtra(Intent.EXTRA_TEXT);

        if (text == null || text.trim().isEmpty()) {
            return;
        }

        Uri url = Uri.parse(getBridge().getConfig().getServerUrl())
            .buildUpon()
            .path("/home")
            .appendQueryParameter("share", text)
            .build();

        getBridge().getWebView().loadUrl(url.toString());
    }
}
