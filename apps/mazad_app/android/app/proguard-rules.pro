# Keep WorkManager, Room databases (WorkDatabase_Impl), and App Startup initializers in release R8 builds
-keep class * extends androidx.room.RoomDatabase {
    public <init>();
}
-keepclassmembers class * extends androidx.room.RoomDatabase {
    public <init>();
}
-keep class androidx.work.** { *; }
-keep class * extends androidx.work.Worker {
    public <init>(...);
}
-keep class * extends androidx.work.ListenableWorker {
    public <init>(...);
}
-keep class * implements androidx.startup.Initializer {
    public <init>();
}
-keepclassmembers class * implements androidx.startup.Initializer {
    public <init>();
}

# Keep our app native classes & notification worker
-keep class com.mazad.syria.mazad_app.** { *; }

# Keep flutter_local_notifications & Gson classes
-keep class com.dexterous.flutterlocalnotifications.** { *; }
-keepattributes Signature
-keepattributes *Annotation*
-keepclassmembers class com.dexterous.flutterlocalnotifications.** { *; }
-keep class com.google.gson.** { *; }

# Keep AndroidX Credentials & Google Sign-In
-keep class androidx.credentials.** { *; }
-keep class com.google.android.gms.auth.** { *; }
