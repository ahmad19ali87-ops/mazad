package com.mazad.syria.mazad_app

import android.app.NotificationChannel
import android.app.NotificationManager
import android.content.Context
import android.os.Build
import android.os.Bundle
import androidx.work.Constraints
import androidx.work.ExistingPeriodicWorkPolicy
import androidx.work.NetworkType
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.PeriodicWorkRequestBuilder
import androidx.work.WorkManager
import io.flutter.embedding.android.FlutterActivity
import java.util.concurrent.TimeUnit

class MainActivity : FlutterActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        ensureNotificationChannel()
        scheduleBackgroundNotifications()
    }

    private fun ensureNotificationChannel() {
        try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                val manager = getSystemService(Context.NOTIFICATION_SERVICE) as? NotificationManager ?: return
                val channel = NotificationChannel(
                    MazadNotificationWorker.CHANNEL_ID,
                    MazadNotificationWorker.CHANNEL_NAME,
                    NotificationManager.IMPORTANCE_HIGH
                ).apply {
                    description = "إشعارات العروض والمتابعات ورسائل الإدارة"
                    enableVibration(true)
                }
                manager.createNotificationChannel(channel)
            }
        } catch (_: Throwable) {
        }
    }

    private fun scheduleBackgroundNotifications() {
        try {
            val constraints = Constraints.Builder()
                .setRequiredNetworkType(NetworkType.CONNECTED)
                .build()

            val periodicWork = PeriodicWorkRequestBuilder<MazadNotificationWorker>(
                15, TimeUnit.MINUTES
            )
                .setConstraints(constraints)
                .build()

            WorkManager.getInstance(applicationContext).enqueueUniquePeriodicWork(
                "mazad_background_notifications",
                ExistingPeriodicWorkPolicy.KEEP,
                periodicWork
            )
        } catch (_: Throwable) {
        }
    }

    override fun onStop() {
        super.onStop()
        try {
            // Trigger a quick background sync shortly after user leaves the app
            val oneTime = OneTimeWorkRequestBuilder<MazadNotificationWorker>()
                .setInitialDelay(2, TimeUnit.MINUTES)
                .build()
            WorkManager.getInstance(applicationContext).enqueue(oneTime)
        } catch (_: Throwable) {
        }
    }
}
