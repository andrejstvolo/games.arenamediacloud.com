# Deployment Process
## Overview
This document outlines the deployment process for the Arena Media Cloud Mobile App, covering both iOS and Android platforms.
## Build Process
### 1. Development Build
```bash
# iOS development build
cd ios
pod install
cd ..
npx react-native run-ios

# Android development build
npx react-native run-android
```
### 2. Staging Build
```bash
# iOS staging build
cd ios
xcodebuild -workspace ArenaMediaCloud.xcworkspace -scheme ArenaMediaCloud -configuration Staging

# Android staging build
cd android
./gradlew assembleStagingRelease
```
### 3. Production Build
```bash
# iOS production build
cd ios
xcodebuild -workspace ArenaMediaCloud.xcworkspace -scheme ArenaMediaCloud -configuration Release

# Android production build
cd android
./gradlew assembleRelease
```
## App Store Deployment
### 1. iOS App Store
1. **Prepare App Store Connect**
   - Create new app version
   - Update app information
   - Prepare screenshots
   - Write release notes
2. **Archive and Upload**
   ```bash
   # Archive the app
   cd ios
   xcodebuild -workspace ArenaMediaCloud.xcworkspace -scheme ArenaMediaCloud -configuration Release archive -archivePath build/ArenaMediaCloud.xcarchive

   # Upload to App Store Connect
   xcodebuild -exportArchive -archivePath build/ArenaMediaCloud.xcarchive -exportOptionsPlist exportOptions.plist -exportPath build/AppStore
   ```
3. **Submit for Review**
   - Complete app information
   - Submit for review
   - Monitor review status
### 2. Google Play Store
1. **Prepare Play Console**
   - Create new release
   - Update app information
   - Prepare store listing
   - Write release notes
2. **Generate Release Bundle**
   ```bash
   # Generate Android App Bundle
   cd android
   ./gradlew bundleRelease
   ```
3. **Upload and Submit**
   - Upload bundle to Play Console
   - Complete release information
   - Submit for review
   - Monitor review status
## Beta Distribution
### 1. TestFlight
1. **Build for TestFlight**
   ```bash
   # Build for TestFlight
   cd ios
   xcodebuild -workspace ArenaMediaCloud.xcworkspace -scheme ArenaMediaCloud -configuration Debug archive -archivePath build/ArenaMediaCloud.xcarchive
   ```
2. **Upload to TestFlight**
   - Upload build to TestFlight
   - Add testers
   - Configure testing groups
### 2. Internal Testing
1. **Generate APK**
   ```bash
   # Generate debug APK
   cd android
   ./gradlew assembleDebug
   ```
2. **Distribute APK**
   - Share APK with testers
   - Collect feedback
   - Track issues
## Version Management
### 1. Version Numbers
```json
{
  "version": "1.0.0",
  "buildNumber": "100"
}
```
### 2. Version Control
```bash
# Update version
npm version patch|minor|major

# Tag release
git tag -a v1.0.0 -m "Release version 1.0.0"
git push origin v1.0.0
```
## Environment Configuration
### 1. Environment Variables
```typescript
// config.ts
export const config = {
  development: {
    apiUrl: 'https://dev-api.arenamediacloud.com',
    analyticsEnabled: false
  },
  staging: {
    apiUrl: 'https://staging-api.arenamediacloud.com',
    analyticsEnabled: true
  },
  production: {
    apiUrl: 'https://api.arenamediacloud.com',
    analyticsEnabled: true
  }
};
```
### 2. Build Configuration
```gradle
// android/app/build.gradle
android {
    buildTypes {
        debug {
            applicationIdSuffix ".debug"
            debuggable true
        }
        staging {
            applicationIdSuffix ".staging"
            debuggable false
        }
        release {
            applicationIdSuffix ""
            debuggable false
        }
    }
}
```
## Monitoring and Analytics
### 1. Crash Reporting
```typescript
// Initialize crash reporting
import crashlytics from '@react-native-firebase/crashlytics';

crashlytics().setCrashlyticsCollectionEnabled(true);
```
### 2. Analytics
```typescript
// Track app events
import analytics from '@react-native-firebase/analytics';

analytics().logEvent('app_open', {
  screen: 'home',
  user_id: userId
});
```
## Security Measures
### 1. Code Signing
```bash
# iOS code signing
security import certificate.p12 -k ~/Library/Keychains/login.keychain

# Android code signing
keytool -genkey -v -keystore release.keystore -alias key_alias -keyalg RSA -keysize 2048 -validity 10000
```
### 2. ProGuard Rules
```proguard
# android/app/proguard-rules.pro
-keep class com.arenamediacloud.** { *; }
-keepclassmembers class com.arenamediacloud.** { *; }
```
## Release Checklist
### 1. Pre-Release
- [ ] Update version numbers
- [ ] Run all tests
- [ ] Update documentation
- [ ] Check dependencies
- [ ] Review changelog
### 2. Build
- [ ] Clean build directory
- [ ] Install dependencies
- [ ] Build for both platforms
- [ ] Verify builds
### 3. Testing
- [ ] Run automated tests
- [ ] Perform manual testing
- [ ] Test on multiple devices
- [ ] Verify all features
### 4. Deployment
- [ ] Upload to stores
- [ ] Submit for review
- [ ] Monitor review status
- [ ] Plan release date
### 5. Post-Release
- [ ] Monitor analytics
- [ ] Track crash reports
- [ ] Gather user feedback
- [ ] Plan next release
## Rollback Procedure
### 1. App Store Rollback
1. **Identify Issue**
   - Monitor crash reports
   - Review user feedback
   - Analyze analytics
2. **Prepare Rollback**
   - Archive previous version
   - Update release notes
   - Submit for review
### 2. Play Store Rollback
1. **Identify Issue**
   - Monitor crash reports
   - Review user feedback
   - Analyze analytics
2. **Prepare Rollback**
   - Generate previous version
   - Update release notes
   - Submit for review
## Continuous Integration
### 1. CI Pipeline
```yaml
# .github/workflows/deploy.yml
name: Deploy
on:
  push:
    tags:
      - 'v*'
jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Install dependencies
        run: npm install
      - name: Build iOS
        run: |
          cd ios
          pod install
          xcodebuild -workspace ArenaMediaCloud.xcworkspace -scheme ArenaMediaCloud -configuration Release
      - name: Build Android
        run: |
          cd android
          ./gradlew assembleRelease
```
### 2. Automated Testing
```yaml
# .github/workflows/test.yml
name: Test
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Install dependencies
        run: npm install
      - name: Run tests
        run: npm test
```
## Documentation
### 1. Release Notes
```markdown
# Version 1.0.0

## Features
- Initial release
- Live streaming support
- Highlight system
- User authentication

## Bug Fixes
- Fixed video playback issues
- Resolved authentication errors

## Improvements
- Enhanced UI performance
- Optimized video loading
```
### 2. API Documentation
- Update API documentation
- Document new endpoints
- Update authentication flows
- Document error codes 