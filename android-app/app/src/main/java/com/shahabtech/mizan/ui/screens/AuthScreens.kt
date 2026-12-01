package com.shahabtech.mizan.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.shahabtech.mizan.R
import com.shahabtech.mizan.data.ApiClient
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.jsonOf
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanTextField
import kotlinx.coroutines.launch

@Composable
fun LoginScreen(vm: MizanViewModel, onLoggedIn: () -> Unit) {
    val c = MizanTheme.colors
    var adminTab by remember { mutableStateOf(false) }
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var server by remember { mutableStateOf(vm.session.value.serverUrl) }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()

    Column(
        Modifier.fillMaxSize().background(c.background).verticalScroll(rememberScrollState()).padding(22.dp),
        verticalArrangement = Arrangement.Center
    ) {
        Box(
            Modifier.clip(RoundedCornerShape(18.dp)).background(c.green).padding(horizontal = 16.dp, vertical = 12.dp)
        ) {
            Text(stringResource(R.string.app_name), fontSize = 30.sp, fontWeight = FontWeight.ExtraBold, color = c.ink)
        }
        Spacer(Modifier.height(6.dp))
        Text(stringResource(R.string.tagline), color = c.inkSoft, fontSize = 14.sp)
        Spacer(Modifier.height(12.dp))
        Box(Modifier.width(56.dp).height(4.dp).clip(RoundedCornerShape(2.dp)).background(c.gold))
        Spacer(Modifier.height(22.dp))

        // The whole form sits on one surface card, like the web login.
        Box(
            Modifier.fillMaxWidth().clip(RoundedCornerShape(20.dp)).background(c.surface)
                .border(1.dp, c.border, RoundedCornerShape(20.dp)).padding(18.dp)
        ) {
        Column {

        // Company / Admin switch: two areas, two sign-ins, same as the web app.
        // Custom segmented control: labels always stay on one line.
        Row(Modifier.fillMaxWidth()) {
            LoginTab(stringResource(R.string.login_company), !adminTab, { adminTab = false }, Modifier.weight(1f))
            Spacer(Modifier.padding(4.dp))
            LoginTab(stringResource(R.string.login_admin), adminTab, { adminTab = true }, Modifier.weight(1f))
        }
        Spacer(Modifier.height(16.dp))
        MizanTextField(email, { email = it }, stringResource(R.string.email))
        Spacer(Modifier.height(10.dp))
        MizanTextField(password, { password = it }, stringResource(R.string.password))
        Spacer(Modifier.height(10.dp))
        MizanTextField(server, { server = it }, stringResource(R.string.server_url))
        Spacer(Modifier.height(18.dp))
        MizanButton(
            stringResource(R.string.sign_in),
            onClick = {
                busy = true
                scope.launch {
                    val base = if (server.endsWith("/")) server else "$server/"
                    val api = com.shahabtech.mizan.data.ApiClient.api(base, "")
                    val body = jsonOf("email" to email.trim(), "password" to password)
                    val result = ApiClient.call { if (adminTab) api.adminLogin(body) else api.login(body) }
                    busy = false
                    result.fold(
                        onSuccess = { resp ->
                            val token = resp.token
                            if (token.isNullOrBlank()) {
                                vm.showToast(resp.message ?: "Login failed.", ok = false)
                            } else {
                                vm.saveLogin(
                                    token, adminTab,
                                    resp.user?.name ?: "", resp.user?.email ?: email.trim(),
                                    resp.user?.company?.name ?: "", base
                                )
                                vm.showToast("Welcome back.")
                                onLoggedIn()
                            }
                        },
                        onFailure = { vm.showToast(it.message ?: "Login failed.", ok = false) }
                    )
                }
            },
            modifier = Modifier.fillMaxWidth(),
            kind = BtnKind.Confirm,
            loading = busy,
            enabled = email.isNotBlank() && password.isNotBlank()
        )
        Spacer(Modifier.height(14.dp))
        // Demo logins: one tap fills the form, no typing needed.
        Row(Modifier.fillMaxWidth()) {
            DemoFillButton("Demo company", {
                adminTab = false
                email = "ahmed@alnoor.sa"
                password = "password"
                vm.showToast("Demo company login filled.")
            }, Modifier.weight(1f))
            Spacer(Modifier.padding(4.dp))
            DemoFillButton("Demo admin", {
                adminTab = true
                email = "admin@mizan.sa"
                password = "password"
                vm.showToast("Demo admin login filled.")
            }, Modifier.weight(1f))
        }
        Spacer(Modifier.height(8.dp))
        Text(
            "Tap a demo button to auto fill. Demo password: password",
            color = c.inkSoft, fontSize = 11.5.sp
        )
        }
        }
    }
}

/** One demo fill chip on the login card. The label never wraps to a second line. */
@Composable
private fun DemoFillButton(label: String, onClick: () -> Unit, modifier: Modifier = Modifier) {
    val c = MizanTheme.colors
    Box(
        modifier
            .height(46.dp)
            .clip(RoundedCornerShape(12.dp))
            .background(c.surfaceAlt)
            .border(1.dp, c.border, RoundedCornerShape(12.dp))
            .clickable { onClick() }
            .padding(horizontal = 8.dp),
        contentAlignment = Alignment.Center
    ) {
        Text(
            label,
            maxLines = 1,
            softWrap = false,
            fontSize = 14.sp,
            fontWeight = FontWeight.SemiBold,
            color = c.blueDark
        )
    }
}

/** One segment of the login switch. The label never wraps to a second line. */
@Composable
private fun LoginTab(label: String, selected: Boolean, onClick: () -> Unit, modifier: Modifier = Modifier) {
    val c = MizanTheme.colors
    Box(
        modifier
            .height(48.dp)
            .clip(RoundedCornerShape(12.dp))
            .background(if (selected) c.blue else c.surface)
            .border(1.dp, if (selected) c.blue else c.border, RoundedCornerShape(12.dp))
            .clickable { onClick() }
            .padding(horizontal = 8.dp),
        contentAlignment = Alignment.Center
    ) {
        Text(
            label,
            maxLines = 1,
            softWrap = false,
            fontSize = 14.sp,
            fontWeight = FontWeight.SemiBold,
            color = if (selected) c.onPrimary else c.blueDark
        )
    }
}
