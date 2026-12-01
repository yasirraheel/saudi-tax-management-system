package com.shahabtech.mizan.data

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map

private val Context.dataStore by preferencesDataStore(name = "mizan_session")

/** Everything the app must remember between launches. */
data class Session(
    val token: String = "",
    val isAdmin: Boolean = false,
    val userName: String = "",
    val userEmail: String = "",
    val companyName: String = "",
    val serverUrl: String = "http://192.168.100.85:8000/api/",
    val themeMode: String = "system", // system | light | dark
    val language: String = "en", // en | ar
    val colorOverrides: Map<String, Long> = emptyMap()
)

class SessionStore(private val context: Context) {
    private object Keys {
        val token = stringPreferencesKey("token")
        val isAdmin = stringPreferencesKey("is_admin")
        val userName = stringPreferencesKey("user_name")
        val userEmail = stringPreferencesKey("user_email")
        val companyName = stringPreferencesKey("company_name")
        val serverUrl = stringPreferencesKey("server_url")
        val themeMode = stringPreferencesKey("theme_mode")
        val language = stringPreferencesKey("language")
        val overrides = stringPreferencesKey("color_overrides")
    }

    val session: Flow<Session> = context.dataStore.data.map { p ->
        Session(
            token = p[Keys.token] ?: "",
            isAdmin = (p[Keys.isAdmin] ?: "0") == "1",
            userName = p[Keys.userName] ?: "",
            userEmail = p[Keys.userEmail] ?: "",
            companyName = p[Keys.companyName] ?: "",
            serverUrl = p[Keys.serverUrl] ?: "http://192.168.100.85:8000/api/",
            themeMode = p[Keys.themeMode] ?: "system",
            language = p[Keys.language] ?: "en",
            colorOverrides = (p[Keys.overrides] ?: "").split(";").mapNotNull { part ->
                val kv = part.split("=")
                if (kv.size == 2) kv[0] to (kv[1].toLongOrNull() ?: return@mapNotNull null) else null
            }.toMap()
        )
    }

    suspend fun saveLogin(token: String, isAdmin: Boolean, name: String, email: String, company: String, serverUrl: String) {
        context.dataStore.edit { p ->
            p[Keys.token] = token
            p[Keys.isAdmin] = if (isAdmin) "1" else "0"
            p[Keys.userName] = name
            p[Keys.userEmail] = email
            p[Keys.companyName] = company
            p[Keys.serverUrl] = serverUrl
        }
    }

    suspend fun clearLogin() {
        context.dataStore.edit { p ->
            p[Keys.token] = ""
            p[Keys.isAdmin] = "0"
            p[Keys.userName] = ""
            p[Keys.userEmail] = ""
            p[Keys.companyName] = ""
        }
    }

    suspend fun setThemeMode(mode: String) = context.dataStore.edit { it[Keys.themeMode] = mode }
    suspend fun setLanguage(lang: String) = context.dataStore.edit { it[Keys.language] = lang }
    suspend fun setServerUrl(url: String) = context.dataStore.edit { it[Keys.serverUrl] = url }

    suspend fun setColorOverride(slot: String, argb: Long?) {
        context.dataStore.edit { p ->
            val current = (p[Keys.overrides] ?: "").split(";").mapNotNull { part ->
                val kv = part.split("=")
                if (kv.size == 2) kv[0] to kv[1] else null
            }.toMap().toMutableMap()
            if (argb == null) current.remove(slot) else current[slot] = argb.toString()
            p[Keys.overrides] = current.entries.joinToString(";") { "${it.key}=${it.value}" }
        }
    }

    suspend fun clearColorOverrides() = context.dataStore.edit { it[Keys.overrides] = "" }
}
