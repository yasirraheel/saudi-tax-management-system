package com.shahabtech.mizan.ui.screens

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Folder
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.material3.FloatingActionButton
import androidx.compose.material3.Icon
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.shahabtech.mizan.data.ApiClient
import com.shahabtech.mizan.data.BudgetRow
import com.shahabtech.mizan.data.ContactRow
import com.shahabtech.mizan.data.DocumentFileRow
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.ProjectRow
import com.shahabtech.mizan.data.TimesheetRow
import com.shahabtech.mizan.data.jsonOf
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanCard
import com.shahabtech.mizan.ui.components.MizanDropdown
import com.shahabtech.mizan.ui.components.MizanEmptyState
import com.shahabtech.mizan.ui.components.MizanTextField
import com.shahabtech.mizan.ui.components.MizanDateField
import com.shahabtech.mizan.ui.components.StatusChip
import kotlinx.coroutines.launch

private fun money(v: Double): String = "SAR %,.2f".format(v)

private fun hhmm(minutes: Int): String = "%d:%02d".format(minutes / 60, minutes % 60)

@Composable
fun ProjectsScreen(vm: MizanViewModel, onNew: () -> Unit) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<ProjectRow>?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().projects() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    Scaffold(containerColor = c.background, floatingActionButton = {
        FloatingActionButton(onClick = onNew, containerColor = c.green, contentColor = c.ink) { Icon(Icons.Filled.Add, null) }
    }) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            val list = rows
            if (list == null) LoadingBox()
            else if (list.isEmpty()) MizanEmptyState(Icons.Filled.Schedule, "No projects yet", "Create a project to start tracking time for a customer job.")
            else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(list) { p ->
                    MizanCard {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Column(Modifier.weight(1f)) {
                                Text(p.name ?: "", fontWeight = FontWeight.Bold, color = c.ink)
                                Text("${p.customer ?: ""} · ${p.billingMethod ?: ""}", color = c.inkSoft, fontSize = 12.sp)
                                Text("${"%.2f".format(p.hoursLogged)} h logged · ${money(p.billedValue)}", color = c.inkSoft, fontSize = 12.sp)
                            }
                            StatusChip(p.status ?: "")
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun ProjectFormScreen(vm: MizanViewModel, onDone: () -> Unit) {
    val c = MizanTheme.colors
    val methods = listOf("Fixed Cost for Project", "Based on Project Hours", "Based on Task Hours", "Based on Staff Hours")
    var name by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var amount by remember { mutableStateOf("") }
    var customers by remember { mutableStateOf<List<ContactRow>>(emptyList()) }
    var customerIdx by remember { mutableStateOf(0) }
    var methodIdx by remember { mutableStateOf(0) }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().contacts() }.onSuccess { resp ->
            customers = (resp.data ?: emptyList()).filter { it.type == "Customer" || it.type == "Both" }
        }
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text("New project", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(name, { name = it }, "Project name")
        MizanTextField(code, { code = it }, "Project code")
        MizanDropdown("Customer", customers.getOrNull(customerIdx)?.displayName ?: customers.getOrNull(customerIdx)?.name ?: "Select a customer", customers.map { it.displayName ?: it.name ?: "" }, { customerIdx = it })
        MizanDropdown("Billing method", methods[methodIdx], methods, { methodIdx = it })
        MizanTextField(amount, { amount = it }, if (methodIdx == 0) "Project cost (SAR)" else "Rate per hour (SAR)", numeric = true)
        MizanButton("Create project", {
            val customer = customers.getOrNull(customerIdx)
            if (name.isBlank() || customer?.id == null) { vm.showToast("Name and customer are required.", ok = false) }
            else {
                busy = true
                scope.launch {
                    val body = jsonOf("name" to name, "code" to code, "contact_id" to customer.id,
                        "billing_method" to methods[methodIdx], "billing_amount" to (amount.toDoubleOrNull() ?: 0.0))
                    ApiClient.call { vm.api().createProject(body) }.fold(
                        onSuccess = { vm.showToast("Project created."); onDone() },
                        onFailure = { vm.showToast(it.message ?: "Save failed.", ok = false) })
                    busy = false
                }
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
    }
}

@Composable
fun TimesheetsScreen(vm: MizanViewModel, onNew: () -> Unit) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<TimesheetRow>?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().timesheets() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    Scaffold(containerColor = c.background, floatingActionButton = {
        FloatingActionButton(onClick = onNew, containerColor = c.green, contentColor = c.ink) { Icon(Icons.Filled.Add, null) }
    }) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            val list = rows
            if (list == null) LoadingBox()
            else if (list.isEmpty()) MizanEmptyState(Icons.Filled.Schedule, "No time logged yet", "Log the first entry with the + button.")
            else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(list) { t ->
                    MizanCard {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Column(Modifier.weight(1f)) {
                                Text("${t.project ?: ""} · ${t.task ?: ""}", fontWeight = FontWeight.Bold, color = c.ink)
                                Text("${t.date ?: ""} · ${t.user ?: ""}", color = c.inkSoft, fontSize = 12.sp)
                                if (!t.notes.isNullOrBlank()) Text(t.notes, color = c.inkSoft, fontSize = 12.sp)
                            }
                            Column(horizontalAlignment = Alignment.End) {
                                Text(hhmm(t.minutes), fontWeight = FontWeight.Bold, color = c.ink)
                                StatusChip(t.status ?: "")
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun LogTimeScreen(vm: MizanViewModel, onDone: () -> Unit) {
    val c = MizanTheme.colors
    var projects by remember { mutableStateOf<List<ProjectRow>>(emptyList()) }
    var projectIdx by remember { mutableStateOf(0) }
    var taskIdx by remember { mutableStateOf(0) }
    var date by remember { mutableStateOf("") }
    var time by remember { mutableStateOf("") }
    var notes by remember { mutableStateOf("") }
    var billableIdx by remember { mutableStateOf(0) }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().projects() }.onSuccess { projects = (it.data ?: emptyList()).filter { p -> p.status == "Active" } }
    }
    val project = projects.getOrNull(projectIdx)
    val tasks = project?.tasks ?: emptyList()
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text("Log time", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanDateField(date, { date = it }, "Date")
        MizanDropdown("Project", project?.name ?: "Select a project", projects.map { it.name ?: "" }, { projectIdx = it; taskIdx = 0 })
        MizanDropdown("Task", if (taskIdx == 0) "No task" else tasks.getOrNull(taskIdx - 1)?.name ?: "No task", listOf("No task") + tasks.map { it.name ?: "" }, { taskIdx = it })
        MizanTextField(time, { time = it }, "Time spent (HH:MM)")
        MizanDropdown("Billable", if (billableIdx == 0) "Yes" else "No", listOf("Yes", "No"), { billableIdx = it })
        MizanTextField(notes, { notes = it }, "Notes")
        MizanButton("Save entry", {
            val parts = time.split(":")
            val minutes = if (parts.size == 2) (parts[0].toIntOrNull() ?: -1) * 60 + (parts[1].toIntOrNull() ?: -1) else -1
            if (project?.id == null || date.isBlank() || minutes <= 0) { vm.showToast("Project, date and a valid HH:MM time are required.", ok = false) }
            else {
                busy = true
                scope.launch {
                    val body = jsonOf("date" to date, "project_id" to project.id,
                        "task_id" to if (taskIdx == 0) null else tasks.getOrNull(taskIdx - 1)?.id,
                        "minutes" to minutes, "billable" to (billableIdx == 0), "notes" to notes)
                    ApiClient.call { vm.api().createTimesheet(body) }.fold(
                        onSuccess = { vm.showToast("Time logged."); onDone() },
                        onFailure = { vm.showToast(it.message ?: "Save failed.", ok = false) })
                    busy = false
                }
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
    }
}

@Composable
fun BudgetsScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<BudgetRow>?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().budgets() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        val list = rows
        if (list == null) LoadingBox()
        else if (list.isEmpty()) MizanEmptyState(Icons.Filled.Folder, "No budgets yet", "Budgets are created on the web app; here you see their totals.")
        else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
            items(list) { b ->
                MizanCard {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Column(Modifier.weight(1f)) {
                            Text(b.name ?: "", fontWeight = FontWeight.Bold, color = c.ink)
                            Text("Fiscal year ${b.fiscalYear ?: ""} · ${b.period ?: ""} · ${b.accounts?.size ?: 0} accounts", color = c.inkSoft, fontSize = 12.sp)
                        }
                        Text(money(b.accounts?.sumOf { it.total } ?: 0.0), fontWeight = FontWeight.Bold, color = c.ink)
                    }
                }
            }
        }
    }
}

@Composable
fun FilesScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<DocumentFileRow>?>(null) }
    var folder by remember { mutableStateOf<String?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().documents() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        val list = rows
        if (list == null) LoadingBox()
        else {
            val folders = listOf("All") + list.mapNotNull { it.folder }.distinct()
            MizanDropdown("Folder", folder ?: "All", folders, { folder = if (it == 0) null else folders[it] })
            val shown = if (folder == null) list else list.filter { it.folder == folder }
            if (shown.isEmpty()) MizanEmptyState(Icons.Filled.Folder, "No documents here", "Upload files on the web app and they appear in this list.")
            else LazyColumn(Modifier.padding(top = 10.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(shown) { d ->
                    MizanCard {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Column(Modifier.weight(1f)) {
                                Text(d.name ?: "", fontWeight = FontWeight.Bold, color = c.ink)
                                Text("${d.folder ?: ""} · ${d.uploadedBy ?: ""} · ${d.uploadedOn ?: ""}", color = c.inkSoft, fontSize = 12.sp)
                            }
                            Column(horizontalAlignment = Alignment.End) {
                                StatusChip(d.type ?: "")
                                Text("${"%,.1f".format(d.size / 1024.0)} KB", color = c.inkSoft, fontSize = 12.sp)
                            }
                        }
                    }
                }
            }
        }
    }
}
