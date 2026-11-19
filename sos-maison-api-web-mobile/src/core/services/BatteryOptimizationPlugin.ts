import { registerPlugin } from '@capacitor/core';

export interface BatteryOptimizationPlugin {
  isIgnoringBatteryOptimizations(): Promise<{ ignoring: boolean }>;
  requestIgnoreBatteryOptimizations(): Promise<void>;
}

/**
 * Native-only (Android). See BatteryOptimizationPlugin.java for why this
 * exists: some OEM skins throttle backgrounded JS hard enough to silently
 * break the incoming-call notification unless the app is exempted.
 */
const BatteryOptimization = registerPlugin<BatteryOptimizationPlugin>('BatteryOptimization');

export default BatteryOptimization;
