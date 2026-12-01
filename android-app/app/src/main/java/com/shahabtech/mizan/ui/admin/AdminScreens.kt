package com.shahabtech.mizan.ui.admin

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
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
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.google.gson.JsonArray
import com.google.gson.JsonObject
import com.shahabtech.mizan.R
import com.shahabtech.mizan.data.ApiClient
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.dbl
import com.shahabtech.mizan.data.int
import com.shahabtech.mizan.data.jsonOf
import com.shahabtech.mizan.data.money
import com.shahabtech.mizan.data.str
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.EmptyText
import com.shahabtech.mizan.ui.components.KpiCard
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanCard
import com.shahabtech.mizan.ui.components.MizanDropdown
import com.shahabtech.mizan.ui.components.MizanTextField
import com.shahabtech.mizan.ui.components.StatusChip
import kotlinx.coroutines.launch

@Composable
fun AdminDashboardScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var data by remember { mutableStateOf<JsonObject?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().adminDashboard() }.fold(onSuccess = { data = it.data }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
    }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Text("Platform Admin", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(12.dp))
        val d = data
        if (d == null) { LoadingBox(); return@Column }
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            KpiCard("Tenants", "${d.int("tenant_count")}", Modifier.weight(1f), accent = c.green)
            KpiCard("Users", "${d.int("user_count")}", Modifier.weight(1f), accent = c.blue)
        }
        Spacer(Modifier.height(12.dp))
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            KpiCard("MRR", money(d.dbl("mrr")), Modifier.weight(1f), accent = c.gold)
            KpiCard("Trials", "${d.int("trials")}", Modifier.weight(1f), accent = c.lime)
        }
        Spacer(Modifier.height(16.dp))
        Text("Latest tenants", fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(8.dp))
        val tenants = d.getAsJsonArray("tenants") ?: JsonArray()
        LazyColumn(verticalArrangement = Arrangement.spacedBy(9.dp)) {
            items(tenants.map { it.asJsonObject }) { t ->
                MizanCard {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Column(Modifier.weight(1f)) {
                            Text(t.str("company"), fontWeight = FontWeight.Bold, color = c.ink)
                            Text("${t.str("owner")} · ${t.str("plan")} · ${t.int("users")} users", color = c.inkSoft, fontSize = 12.sp)
                        }
                        StatusChip(t.str("status"))
                    }
                }
            }
        }
    }
}

@Composable
fun AdminTenantsScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<JsonObject>?>(null) }
    var company by remember { mutableStateOf("") }
    var owner by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var plans by remember { mutableStateOf<List<JsonObject>>(emptyList()) }
    var planIdx by remember { mutableStateOf(0) }
    val scope = rememberCoroutineScope()
    suspend fun reload() {
        ApiClient.call { vm.api().adminTenants() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
        ApiClient.call { vm.api().adminPlans() }.fold(onSuccess = { plans = it.data ?: emptyList() }, onFailure = {})
    }
    LaunchedEffect(Unit) { reload() }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState())) {
        Text(stringResource(R.string.tenants), fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(10.dp))
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("New tenant", fontWeight = FontWeight.SemiBold, color = c.ink)
                MizanTextField(company, { company = it }, "Company name")
                MizanTextField(owner, { owner = it }, "Owner name")
                MizanTextField(email, { email = it }, "Owner email")
                MizanDropdown("Plan", plans.getOrNull(planIdx)?.str("name") ?: "", plans.map { it.str("name") }, { planIdx = it })
                MizanButton("Create tenant", {
                    scope.launch {
                        ApiClient.call { vm.api().adminCreateTenant(jsonOf("company" to company, "owner" to owner, "email" to email, "plan" to (plans.getOrNull(planIdx)?.str("name") ?: "Starter"))) }.fold(
                            onSuccess = { vm.showToast("Tenant created. Owner password is 'password' until changed."); company = ""; owner = ""; email = ""; reload() },
                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                    }
                }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm)
            }
        }
        Spacer(Modifier.height(12.dp))
        val list = rows
        if (list == null) LoadingBox() else if (list.isEmpty()) EmptyText("No tenants yet.")
        else list.forEach { t ->
            MizanCard {
                Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text(t.str("name"), fontWeight = FontWeight.Bold, color = c.ink)
                        StatusChip(t.str("status"))
                    }
                    Text("${t.str("owner")} · ${t.str("owner_email")}", color = c.inkSoft, fontSize = 12.sp)
                    Text("${t.str("plan")} · ${t.int("users")} users · joined ${t.str("joined")}", color = c.inkSoft, fontSize = 12.sp)
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        if (t.str("status") != "Active") MizanButton("Activate", {
                            scope.launch { ApiClient.call { vm.api().adminUpdateTenant(t.int("id"), jsonOf("name" to t.str("name"), "status" to "Active", "plan" to t.str("plan"))) }.fold(onSuccess = { reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                        }, kind = BtnKind.Confirm)
                        if (t.str("status") != "Suspended") MizanButton("Suspend", {
                            scope.launch { ApiClient.call { vm.api().adminUpdateTenant(t.int("id"), jsonOf("name" to t.str("name"), "status" to "Suspended", "plan" to t.str("plan"))) }.fold(onSuccess = { reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                        }, kind = BtnKind.Danger)
                    }
                }
            }
            Spacer(Modifier.height(9.dp))
        }
    }
}

@Composable
fun AdminUsersScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<JsonObject>?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().adminUsers() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Text(stringResource(R.string.users), fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(10.dp))
        val list = rows
        if (list == null) LoadingBox() else if (list.isEmpty()) EmptyText("No users yet.")
        else LazyColumn(verticalArrangement = Arrangement.spacedBy(9.dp)) {
            items(list) { u ->
                MizanCard {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Column(Modifier.weight(1f)) {
                            Text(u.str("name"), fontWeight = FontWeight.Bold, color = c.ink)
                            Text("${u.str("email")} · ${u.str("company")}", color = c.inkSoft, fontSize = 12.sp)
                        }
                        StatusChip(u.str("role"))
                    }
                }
            }
        }
    }
}

@Composable
fun AdminPlansScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<JsonObject>?>(null) }
    var name by remember { mutableStateOf("") }
    var price by remember { mutableStateOf("") }
    var companies by remember { mutableStateOf("") }
    var users by remember { mutableStateOf("") }
    var scans by remember { mutableStateOf("") }
    val scope = rememberCoroutineScope()
    suspend fun reload() { ApiClient.call { vm.api().adminPlans() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() }) }
    LaunchedEffect(Unit) { reload() }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState())) {
        Text(stringResource(R.string.plans), fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(10.dp))
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("New plan", fontWeight = FontWeight.SemiBold, color = c.ink)
                MizanTextField(name, { name = it }, "Name")
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    Column(Modifier.weight(1f)) { MizanTextField(price, { price = it }, "Price SAR", numeric = true) }
                    Column(Modifier.weight(1f)) { MizanTextField(companies, { companies = it }, "Companies", numeric = true) }
                }
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    Column(Modifier.weight(1f)) { MizanTextField(users, { users = it }, "Users", numeric = true) }
                    Column(Modifier.weight(1f)) { MizanTextField(scans, { scans = it }, "Scans", numeric = true) }
                }
                MizanButton("Create plan", {
                    scope.launch {
                        ApiClient.call { vm.api().adminCreatePlan(jsonOf("name" to name, "price" to (price.toIntOrNull() ?: 0), "companies" to (companies.toIntOrNull() ?: 0), "users" to (users.toIntOrNull() ?: 0), "scans" to (scans.toIntOrNull() ?: 0))) }.fold(
                            onSuccess = { vm.showToast("Plan created. It is live on the pricing page."); name = ""; price = ""; reload() },
                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                    }
                }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm)
            }
        }
        Spacer(Modifier.height(12.dp))
        val list = rows
        if (list == null) LoadingBox() else list.forEach { p ->
            MizanCard {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Column {
                        Text(p.str("name"), fontWeight = FontWeight.Bold, color = c.ink)
                        Text("${p.int("companies")} companies · ${p.int("users")} users · ${p.int("scans")} scans", color = c.inkSoft, fontSize = 12.sp)
                    }
                    Text("SAR ${p.int("price")}", fontWeight = FontWeight.Bold, color = c.blueDark)
                }
            }
            Spacer(Modifier.height(9.dp))
        }
    }
}

@Composable
fun AdminContentScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var heroTitle by remember { mutableStateOf("") }
    var heroText by remember { mutableStateOf("") }
    var announcement by remember { mutableStateOf("") }
    var footerAbout by remember { mutableStateOf("") }
    var platform by remember { mutableStateOf("") }
    var supportEmail by remember { mutableStateOf("") }
    var trialDays by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().adminContent() }.onSuccess { resp ->
            val d = resp.data ?: return@onSuccess
            heroTitle = d.str("hero_title"); heroText = d.str("hero_text"); announcement = d.str("announcement"); footerAbout = d.str("footer_about")
        }
        ApiClient.call { vm.api().adminSettings() }.onSuccess { resp ->
            val d = resp.data ?: return@onSuccess
            platform = d.str("platform_name"); supportEmail = d.str("support_email"); trialDays = d.str("trial_days")
        }
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(stringResource(R.string.content), fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(heroTitle, { heroTitle = it }, "Hero title")
        MizanTextField(heroText, { heroText = it }, "Hero text", multiline = true)
        MizanTextField(announcement, { announcement = it }, "Announcement")
        MizanTextField(footerAbout, { footerAbout = it }, "Footer about", multiline = true)
        MizanButton("Save content", {
            busy = true
            scope.launch {
                ApiClient.call { vm.api().adminUpdateContent(jsonOf("hero_title" to heroTitle, "hero_text" to heroText, "announcement" to announcement, "footer_about" to footerAbout)) }.fold(
                    onSuccess = { vm.showToast("Content saved.") },
                    onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                busy = false
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
        Spacer(Modifier.height(8.dp))
        Text(stringResource(R.string.settings), fontSize = 17.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(platform, { platform = it }, "Platform name")
        MizanTextField(supportEmail, { supportEmail = it }, "Support email")
        MizanTextField(trialDays, { trialDays = it }, "Trial days", numeric = true)
        MizanButton("Save settings", {
            busy = true
            scope.launch {
                ApiClient.call { vm.api().adminUpdateSettings(jsonOf("platform" to platform, "support_email" to supportEmail, "trial_days" to trialDays)) }.fold(
                    onSuccess = { vm.showToast("Settings saved.") },
                    onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                busy = false
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
        MizanButton(stringResource(R.string.sign_out), { vm.logout {} }, Modifier.fillMaxWidth(), kind = BtnKind.Danger)
    }
}
