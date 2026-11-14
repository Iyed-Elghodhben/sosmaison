import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'com.sosmaison.app',
  appName: 'SOSMaison',
  webDir: 'dist',
  server: {
    androidScheme: 'https',
  },
};

export default config;
