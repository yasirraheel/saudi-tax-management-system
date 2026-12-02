package com.shahabtech.mizan.data

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.shahabtech.mizan.AppViewModel
import com.shahabtech.mizan.ui.components.ToastMsg
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch

/** Shared state for every screen: the API handle, toasts and sign out. */
class MizanViewModel(private val app: AppViewModel) : ViewModel() {
    val session: StateFlow<Session> = app.session
    private val _toast = MutableStateFlow<ToastMsg?>(null)
    val toast: StateFlow<ToastMsg?> = _toast

    init {
        ApiClient.onUnauthorized = { expireSession() }
    }

    /** A 401 means the saved token is dead: drop it so the root sends the user to sign in. */
    fun expireSession() {
        if (session.value.token.isBlank()) return
        viewModelScope.launch {
            app.storeRef.clearLogin()
            _toast.value = ToastMsg("Session expired. Please sign in again.", false)
        }
    }

    fun api(): ApiService {
        val s = session.value
        return ApiClient.api(s.serverUrl, s.token)
    }

    fun showToast(text: String, ok: Boolean = true) {
        _toast.value = ToastMsg(text, ok)
    }

    fun clearToast() { _toast.value = null }

    fun logout(onDone: () -> Unit) {
        viewModelScope.launch {
            runCatching { ApiClient.call { api().logout() } }
            app.storeRef.clearLogin()
            onDone()
        }
    }

    suspend fun saveLogin(token: String, isAdmin: Boolean, name: String, email: String, company: String, serverUrl: String) {
        app.storeRef.saveLogin(token, isAdmin, name, email, company, serverUrl)
    }

    fun setThemeMode(mode: String) = viewModelScope.launch { app.storeRef.setThemeMode(mode) }
    fun setLanguage(lang: String) = viewModelScope.launch { app.storeRef.setLanguage(lang) }
    fun setColorOverride(slot: String, argb: Long?) = viewModelScope.launch { app.storeRef.setColorOverride(slot, argb) }
    fun clearColorOverrides() = viewModelScope.launch { app.storeRef.clearColorOverrides() }
}
