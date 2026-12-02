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
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.google.gson.JsonObject
import com.shahabtech.mizan.R
import com.shahabtech.mizan.data.ApiClient
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.dbl
import com.shahabtech.mizan.data.int
import com.shahabtech.mizan.data.jsonOf
import com.shahabtech.mizan.data.str
import com.shahabtech.mizan.theme.DarkPalette
import com.shahabtech.mizan.theme.LightPalette
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanCard
import com.shahabtech.mizan.ui.components.MizanConfirmDialog
import com.shahabtech.mizan.ui.components.MizanDropdown
import com.shahabtech.mizan.ui.components.MizanOutlineButton
import com.shahabtech.mizan.ui.components.MizanTextField
import com.shahabtech.mizan.ui.components.StatusChip
import kotlinx.coroutines.launch

@Composable
fun CompanySettingsScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var name by remember { mutableStateOf("") }
    var vat by remember { mutableStateOf("") }
    var cr by remember { mutableStateOf("") }
    var city by remember { mutableStateOf("") }
    var street by remember { mutableStateOf("") }
    var building by remember { mutableStateOf("") }
    var district by remember { mutableStateOf("") }
    var postal by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().settings() }.onSuccess { resp ->
            val d = resp.data ?: return@onSuccess
            name = d.str("name"); vat = d.str("vat_number"); cr = d.str("cr_number"); city = d.str("city")
            street = d.str("street"); building = d.str("building_number"); district = d.str("district"); postal = d.str("postal_code")
        }
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        MizanTextField(name, { name = it }, "Company name")
        MizanTextField(vat, { vat = it }, "VAT number")
        MizanTextField(cr, { cr = it }, "CR number")
        MizanTextField(city, { city = it }, "City")
        MizanTextField(street, { street = it }, "Street")
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Column(Modifier.weight(1f)) { MizanTextField(building, { building = it }, "Building no.") }
            Column(Modifier.weight(1f)) { MizanTextField(postal, { postal = it }, "Postal code") }
        }
        MizanTextField(district, { district = it }, "District")
        MizanButton(stringResource(R.string.save), {
            busy = true
            scope.launch {
                ApiClient.call { vm.api().updateSettings(jsonOf("name" to name, "vat_number" to vat, "cr_number" to cr, "city" to city, "street" to street, "building_number" to building, "district" to district, "postal_code" to postal)) }.fold(
                    onSuccess = { vm.showToast("Settings saved.") },
                    onFailure = { vm.showToast(it.message ?: "Save failed.", ok = false) })
                busy = false
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
    }
}

@Composable
fun FatooraScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var fatoora by remember { mutableStateOf<JsonObject?>(null) }
    var otp by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()

    suspend fun reload() {
        ApiClient.call { vm.api().settings() }.onSuccess { fatoora = it.data?.getAsJsonObject("fatoora") }
    }
    LaunchedEffect(Unit) { reload() }
    val f = fatoora
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        if (f == null) { LoadingBox(); return@Column }
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("1. Key pair and CSR", fontWeight = FontWeight.SemiBold, color = c.ink)
                    StatusChip(if (f.get("has_key")?.asBoolean == true) "Ready" else "Not done")
                }
                Text("Environment: ${f.str("env")} · Chain at ICV ${f.int("icv")}", color = c.inkSoft, fontSize = 12.sp)
                MizanButton("Generate key pair and CSR", {
                    busy = true
                    scope.launch {
                        ApiClient.call { vm.api().fatooraKeys() }.fold(
                            onSuccess = { vm.showToast("New key pair and CSR generated."); reload() },
                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                        busy = false
                    }
                }, Modifier.fillMaxWidth(), loading = busy)
            }
        }
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("2. Compliance CSID", fontWeight = FontWeight.SemiBold, color = c.ink)
                    StatusChip(if (f.get("compliance_ready")?.asBoolean == true) "Ready" else "Not done")
                }
                MizanTextField(otp, { otp = it }, "OTP from the Fatoora portal")
                MizanButton("Request compliance CSID", {
                    busy = true
                    scope.launch {
                        ApiClient.call { vm.api().fatooraCompliance(jsonOf("otp" to otp)) }.fold(
                            onSuccess = { vm.showToast(it.str("message").ifBlank { "Done." }); reload() },
                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                        busy = false
                    }
                }, Modifier.fillMaxWidth(), loading = busy)
            }
        }
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Text("3. Compliance check", fontWeight = FontWeight.SemiBold, color = c.ink)
                Text("Sends the three sample documents to ZATCA with the compliance CSID.", color = c.inkSoft, fontSize = 12.sp)
                MizanButton("Run compliance check", {
                    busy = true
                    scope.launch {
                        ApiClient.call { vm.api().fatooraComplianceCheck() }.fold(
                            onSuccess = { vm.showToast("Samples sent. Check the results on the portal."); },
                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                        busy = false
                    }
                }, Modifier.fillMaxWidth(), loading = busy)
            }
        }
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("4. Production CSID", fontWeight = FontWeight.SemiBold, color = c.ink)
                    StatusChip(if (f.get("production_ready")?.asBoolean == true) "Ready" else "Not done")
                }
                MizanButton("Request production CSID", {
                    busy = true
                    scope.launch {
                        ApiClient.call { vm.api().fatooraProduction() }.fold(
                            onSuccess = { vm.showToast(it.str("message").ifBlank { "Done." }); reload() },
                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                        busy = false
                    }
                }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
            }
        }
    }
}

@Composable
fun CompanyUsersScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var users by remember { mutableStateOf<List<JsonObject>?>(null) }
    var name by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var roleIdx by remember { mutableStateOf(2) }
    var deleteId by remember { mutableStateOf<Int?>(null) }
    var editingId by remember { mutableStateOf<Int?>(null) }
    var statusIdx by remember { mutableStateOf(0) }
    val scrollState = rememberScrollState()
    val scope = rememberCoroutineScope()
    val roles = listOf("Owner", "Admin", "Accountant", "Viewer")
    val statuses = listOf("Active", "Inactive")
    suspend fun reload() { ApiClient.call { vm.api().users() }.fold(onSuccess = { users = it.data ?: emptyList() }, onFailure = { users = emptyList() }) }
    LaunchedEffect(Unit) { reload() }
    LaunchedEffect(editingId) { if (editingId != null) scrollState.animateScrollTo(0) }
    fun openUser(u: JsonObject) {
        editingId = u.int("id")
        name = u.str("name")
        email = u.str("email")
        password = ""
        roleIdx = roles.indexOf(u.str("role")).coerceAtLeast(0)
        statusIdx = statuses.indexOf(u.str("status")).coerceAtLeast(0)
    }
    fun resetForm() {
        editingId = null
        name = ""; email = ""; password = ""; roleIdx = 2; statusIdx = 0
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(scrollState)) {
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                if (editingId != null) Text("Edit user", fontWeight = FontWeight.SemiBold, color = c.ink)
                MizanTextField(name, { name = it }, "Name")
                MizanTextField(email, { email = it }, "Email")
                MizanTextField(password, { password = it }, if (editingId != null) "New password (optional)" else "Password (min 8)")
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    Column(Modifier.weight(1f)) { MizanDropdown("Role", roles[roleIdx], roles, { roleIdx = it }) }
                    if (editingId != null) Column(Modifier.weight(1f)) { MizanDropdown("Status", statuses[statusIdx], statuses, { statusIdx = it }) }
                }
                MizanButton(if (editingId != null) "Save changes" else "Add user", {
                    scope.launch {
                        if (editingId == null) {
                            ApiClient.call { vm.api().createUser(jsonOf("name" to name, "email" to email, "password" to password, "role" to roles[roleIdx])) }.fold(
                                onSuccess = { vm.showToast("User added."); resetForm(); reload() },
                                onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                        } else {
                            ApiClient.call { vm.api().updateUser(editingId!!, jsonOf("name" to name, "email" to email, "role" to roles[roleIdx], "status" to statuses[statusIdx], "password" to password.ifBlank { null })) }.fold(
                                onSuccess = { vm.showToast("User updated."); resetForm(); reload() },
                                onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                        }
                    }
                }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm)
                if (editingId != null) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp, alignment = androidx.compose.ui.Alignment.End)) {
                        MizanOutlineButton("Delete", { deleteId = editingId }, kind = BtnKind.Danger)
                        MizanOutlineButton("Cancel", { resetForm() }, kind = BtnKind.Primary)
                    }
                }
            }
        }
        Spacer(Modifier.height(12.dp))
        val list = users
        if (list == null) LoadingBox() else list.forEach { u ->
            MizanCard(modifier = Modifier.clickable { openUser(u) }) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Column(Modifier.weight(1f)) {
                        Text(u.str("name"), fontWeight = FontWeight.Medium, color = c.ink)
                        Text(u.str("email"), color = c.inkSoft, fontSize = 12.sp)
                    }
                    StatusChip(u.str("role"))
                }
            }
            Spacer(Modifier.height(8.dp))
        }
        MizanConfirmDialog(deleteId != null, "Are you sure?", "Delete this user? They will no longer be able to sign in.", "Yes, delete",
            onConfirm = {
                val target = deleteId
                deleteId = null
                if (target != null) scope.launch {
                    ApiClient.call { vm.api().deleteUser(target) }.fold(
                        onSuccess = { vm.showToast("User deleted."); resetForm(); reload() },
                        onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                }
            },
            onDismiss = { deleteId = null })
    }
}

@Composable
fun SubscriptionScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var data by remember { mutableStateOf<JsonObject?>(null) }
    val scope = rememberCoroutineScope()
    suspend fun reload() { ApiClient.call { vm.api().subscription() }.onSuccess { data = it.data } }
    LaunchedEffect(Unit) { reload() }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState())) {
        val d = data
        if (d == null) { LoadingBox(); return@Column }
        val current = d.getAsJsonObject("current")?.str("name") ?: ""
        Text("Current plan: $current", color = c.inkSoft)
        Spacer(Modifier.height(10.dp))
        (d.getAsJsonArray("plans") ?: com.google.gson.JsonArray()).forEach { p ->
            val plan = p.asJsonObject
            MizanCard {
                Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text(plan.str("name"), fontWeight = FontWeight.Bold, color = c.ink, fontSize = 16.sp)
                        Text("SAR ${plan.int("price")}/mo", fontWeight = FontWeight.Bold, color = c.blueDark)
                    }
                    Text("${plan.int("users_limit")} users · ${plan.int("scans_quota")} scans", color = c.inkSoft, fontSize = 12.sp)
                    (plan.getAsJsonArray("features") ?: com.google.gson.JsonArray()).forEach { f ->
                        Text("· ${f.asString}", color = c.inkSoft, fontSize = 12.sp)
                    }
                    if (plan.str("name") != current) {
                        MizanButton("Switch to ${plan.str("name")}", {
                            scope.launch {
                                ApiClient.call { vm.api().switchPlan(jsonOf("plan" to plan.str("name"))) }.fold(
                                    onSuccess = { vm.showToast("Plan switched."); reload() },
                                    onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                            }
                        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm)
                    } else {
                        StatusChip("Current plan")
                    }
                }
            }
            Spacer(Modifier.height(10.dp))
        }
    }
}

@Composable
fun AppearanceScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    val session = vm.session.value
    val themeModes = listOf("system", "light", "dark")
    val themeLabels = listOf(stringResource(R.string.theme_system), stringResource(R.string.theme_light), stringResource(R.string.theme_dark))
    val slots = listOf(
        "green" to LightPalette.green, "gold" to LightPalette.gold, "blue" to LightPalette.blue,
        "magenta" to LightPalette.magenta, "lime" to LightPalette.lime
    )
    val extras = listOf(DarkPalette.greenDark, LightPalette.blueDark, LightPalette.magentaSoft, LightPalette.ink, LightPalette.goldSoft, LightPalette.lime)
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        MizanDropdown("Theme", themeLabels[themeModes.indexOf(session.themeMode).coerceAtLeast(0)], themeLabels, { vm.setThemeMode(themeModes[it]) })
        MizanDropdown(stringResource(R.string.language), if (session.language == "ar") "العربية" else "English", listOf("English", "العربية"), { vm.setLanguage(if (it == 1) "ar" else "en") })
        Text(stringResource(R.string.brand_colors), fontWeight = FontWeight.Bold, color = c.ink)
        Text(stringResource(R.string.brand_colors_hint), color = c.inkSoft, fontSize = 12.sp)
        slots.forEach { (slot, base) ->
            val current = session.colorOverrides[slot]?.let { Color(it.toULong()) } ?: base
            Text(slot.replaceFirstChar { it.uppercase() }, color = c.ink, fontWeight = FontWeight.Medium)
            Row(horizontalArrangement = Arrangement.spacedBy(9.dp)) {
                (listOf(base) + extras).distinct().forEach { color ->
                    val argb = color.toArgb().toLong()
                    Box(
                        Modifier.size(38.dp).clip(RoundedCornerShape(10.dp)).background(color)
                            .border(if (current == color) 3.dp else 1.dp, if (current == color) c.ink else c.border, RoundedCornerShape(10.dp))
                            .clickable { vm.setColorOverride(slot, argb) }
                    )
                }
            }
        }
        MizanButton(stringResource(R.string.reset), { vm.clearColorOverrides() }, Modifier.fillMaxWidth(), kind = BtnKind.Ghost)
        MizanButton(stringResource(R.string.sign_out), { vm.logout {} }, Modifier.fillMaxWidth(), kind = BtnKind.Danger)
    }
}
