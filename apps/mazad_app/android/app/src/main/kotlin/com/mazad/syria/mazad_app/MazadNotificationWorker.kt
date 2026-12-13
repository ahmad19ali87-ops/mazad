package com.mazad.syria.mazad_app

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.work.Worker
import androidx.work.WorkerParameters
import org.json.JSONObject
import java.io.BufferedReader
import java.io.InputStreamReader
import java.net.HttpURLConnection
import java.net.URL

class MazadNotificationWorker(
    private val ctx: Context,
    workerParams: WorkerParameters
) : Worker(ctx, workerParams) {

    companion object {
        const val CHANNEL_ID = "mazad_syria_alerts"
        const val CHANNEL_NAME = "إشعارات صفقه Safqah"
        const val API_FEED_URL = "https://mazad.ahmadinsights.online/api/notifications/feed"
    }

    override fun doWork(): Result {
        return try {
            val prefs = ctx.getSharedPreferences("FlutterSharedPreferences", Context.MODE_PRIVATE)
            val token = prefs.getString("flutter.auth_token", null)
            val lastSeenBroadcastId = prefs.getLong("flutter.last_seen_broadcast_id", 0L)
            val lastSeenUserNotifId = prefs.getLong("flutter.last_seen_user_notif_id", 0L)

            val url = URL("$API_FEED_URL?since_broadcast_id=$lastSeenBroadcastId")
            val conn = (url.openConnection() as HttpURLConnection).apply {
                requestMethod = "GET"
                connectTimeout = 10000
                readTimeout = 10000
                setRequestProperty("Accept", "application/json")
                if (!token.isNullOrEmpty()) {
                    setRequestProperty("Authorization", "Bearer $token")
                }
            }

            if (conn.responseCode != HttpURLConnection.HTTP_OK) {
                conn.disconnect()
                return Result.retry()
            }

            val responseText = BufferedReader(InputStreamReader(conn.inputStream)).use { it.readText() }
            conn.disconnect()

            val json = JSONObject(responseText)
            if (!json.optBoolean("success", false)) {
                return Result.success()
            }

            val latestBroadcastId = json.optLong("latest_broadcast_id", lastSeenBroadcastId)
            val dataArray = json.optJSONArray("data")
            var maxUserNotifId = lastSeenUserNotifId
            var shownCount = 0

            if (dataArray != null) {
                for (i in 0 until dataArray.length()) {
                    val item = dataArray.optJSONObject(i) ?: continue
                    val feedKey = item.optString("feed_key", "")
                    val itemId = item.optLong("id", 0L)
                    val isRead = item.optBoolean("is_read", false)
                    val title = item.optString("title", "إشعار جديد من صفقه Safqah")
                    val message = item.optString("message", "")

                    val shouldNotify = if (feedKey.startsWith("user_")) {
                        !isRead && itemId > lastSeenUserNotifId
                    } else {
                        itemId > lastSeenBroadcastId
                    }

                    if (shouldNotify && shownCount < 3) {
                        showSystemNotification(
                            notificationId = (System.currentTimeMillis() % 100000).toInt() + i,
                            title = title,
                            body = message
                        )
                        shownCount++
                    }

                    if (feedKey.startsWith("user_") && itemId > maxUserNotifId) {
                        maxUserNotifId = itemId
                    }
                }
            }

            prefs.edit().apply {
                if (latestBroadcastId > lastSeenBroadcastId) {
                    putLong("flutter.last_seen_broadcast_id", latestBroadcastId)
                }
                if (maxUserNotifId > lastSeenUserNotifId) {
                    putLong("flutter.last_seen_user_notif_id", maxUserNotifId)
                }
                apply()
            }

            Result.success()
        } catch (_: Exception) {
            Result.retry()
        }
    }

    private fun showSystemNotification(notificationId: Int, title: String, body: String) {
        val manager = ctx.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel(
                CHANNEL_ID,
                CHANNEL_NAME,
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "إشعارات العروض والمتابعات ورسائل الإدارة"
                enableVibration(true)
            }
            manager.createNotificationChannel(channel)
        }

        val intent = Intent(ctx, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
            putExtra("open_notifications", true)
        }

        val pendingFlags = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        } else {
            PendingIntent.FLAG_UPDATE_CURRENT
        }

        val pendingIntent = PendingIntent.getActivity(ctx, notificationId, intent, pendingFlags)

        val builder = NotificationCompat.Builder(ctx, CHANNEL_ID)
            .setSmallIcon(R.mipmap.ic_launcher)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setAutoCancel(true)
            .setContentIntent(pendingIntent)

        manager.notify(notificationId, builder.build())
    }
}
