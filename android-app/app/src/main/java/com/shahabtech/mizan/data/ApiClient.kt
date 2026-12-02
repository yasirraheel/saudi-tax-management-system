package com.shahabtech.mizan.data

import com.google.gson.GsonBuilder
import com.google.gson.JsonObject
import com.google.gson.JsonParser
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.OkHttpClient
import retrofit2.HttpException
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

/** Builds the Retrofit service for the current server + token, and runs calls with friendly errors. */
object ApiClient {
    const val BASE_URL = "https://previewforge.online/api/"

    @Volatile private var cachedBase: String = ""
    @Volatile private var cachedToken: String = ""
    @Volatile private var service: ApiService? = null
    @Volatile private var unauthorizedHandledToken: String = ""

    /** Set by the view model: clears the saved session when the server rejects its token. */
    @Volatile var onUnauthorized: (() -> Unit)? = null

    fun api(baseUrl: String, token: String): ApiService {
        if (token != unauthorizedHandledToken) unauthorizedHandledToken = ""
        if (service != null && baseUrl == cachedBase && token == cachedToken) return service!!
        val client = OkHttpClient.Builder()
            .connectTimeout(30, TimeUnit.SECONDS)
            .readTimeout(60, TimeUnit.SECONDS)
            .addInterceptor { chain ->
                val req = chain.request().newBuilder()
                    .addHeader("Accept", "application/json")
                    .apply { if (token.isNotBlank()) addHeader("Authorization", "Bearer $token") }
                    .build()
                chain.proceed(req)
            }
            .build()
        val retrofit = Retrofit.Builder()
            .baseUrl(if (baseUrl.endsWith("/")) baseUrl else "$baseUrl/")
            .client(client)
            .addConverterFactory(GsonConverterFactory.create(GsonBuilder().create()))
            .build()
        cachedBase = baseUrl
        cachedToken = token
        service = retrofit.create(ApiService::class.java)
        return service!!
    }

    /** Run an API call and return either its value or a readable error message. */
    suspend fun <T> call(block: suspend () -> T): Result<T> = withContext(Dispatchers.IO) {
        try {
            Result.success(block())
        } catch (e: HttpException) {
            val raw = try { e.response()?.errorBody()?.string() } catch (_: Exception) { null }
            val msg = try {
                val json = JsonParser.parseString(raw ?: "").asJsonObject
                when {
                    json.has("message") -> json.get("message").asString
                    json.has("errors") -> json.getAsJsonObject("errors").entrySet().firstOrNull()?.value?.asJsonArray?.firstOrNull()?.asString ?: "Please check the form."
                    else -> "Request failed (${e.code()})."
                }
            } catch (_: Exception) { "Request failed (${e.code()})." }
            if (e.code() == 401 && cachedToken.isNotBlank() && unauthorizedHandledToken != cachedToken) {
                unauthorizedHandledToken = cachedToken
                onUnauthorized?.invoke()
            }
            Result.failure(Exception(msg))
        } catch (e: Exception) {
            Result.failure(Exception(e.message ?: "Could not reach the server. Check the server URL and your connection."))
        }
    }
}

fun jsonOf(vararg pairs: Pair<String, Any?>): JsonObject {
    val obj = JsonObject()
    for ((k, v) in pairs) {
        when (v) {
            null -> obj.add(k, com.google.gson.JsonNull.INSTANCE)
            is String -> obj.addProperty(k, v)
            is Number -> obj.addProperty(k, v)
            is Boolean -> obj.addProperty(k, v)
            is JsonObject -> obj.add(k, v)
            is com.google.gson.JsonArray -> obj.add(k, v)
        }
    }
    return obj
}

fun JsonObject.str(key: String): String =
    if (has(key) && !get(key).isJsonNull) get(key).asString else ""

fun JsonObject.dbl(key: String): Double =
    if (has(key) && !get(key).isJsonNull) runCatching { get(key).asDouble }.getOrDefault(0.0) else 0.0

fun JsonObject.int(key: String): Int =
    if (has(key) && !get(key).isJsonNull) runCatching { get(key).asInt }.getOrDefault(0) else 0

fun money(v: Double): String = "SAR " + String.format("%,.2f", v)

/**
 * Short form for dashboard KPI cards, where the full figure wraps to a second
 * line and makes one card taller than the rest. Below 10,000 the full number
 * with no decimals; from 10,000 up K form (13.8K, 250K); from a million M form.
 * Lists and detail screens keep the exact money() figure.
 */
fun compactMoney(v: Double): String {
    val sign = if (v < 0) "-" else ""
    val abs = kotlin.math.abs(v)
    val core = when {
        abs < 10_000 -> String.format("%,.0f", abs)
        abs < 1_000_000 -> trimmedK(abs / 1_000) + "K"
        else -> trimmedK(abs / 1_000_000) + "M"
    }
    return "SAR " + sign + core
}

private fun trimmedK(v: Double): String {
    val s = String.format("%.1f", v)
    return if (s.endsWith(".0")) s.dropLast(2) else s
}
