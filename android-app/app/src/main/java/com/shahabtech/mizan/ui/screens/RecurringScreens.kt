package com.shahabtech.mizan.ui.screens

import androidx.compose.foundation.clickable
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
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Repeat
import androidx.compose.material3.FloatingActionButton
import androidx.compose.material3.Icon
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.google.gson.JsonArray
import com.google.gson.JsonObject
import com.shahabtech.mizan.data.ApiClient
import com.shahabtech.mizan.data.ContactRow
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.RecurringRow
import com.shahabtech.mizan.data.TaxRow
import com.shahabtech.mizan.data.int
import com.shahabtech.mizan.data.str
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.EmptyText
import com.shahabtech.mizan.ui.components.MizanEmptyState
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanCard
import com.shahabtech.mizan.ui.components.MizanConfirmDialog
import com.shahabtech.mizan.ui.components.MizanDropdown
import com.shahabtech.mizan.ui.components.MizanOutlineButton
import com.shahabtech.mizan.ui.components.MizanTextField
import com.shahabtech.mizan.ui.components.MizanDateField
import com.shahabtech.mizan.ui.components.StatusChip
import kotlinx.coroutines.launch

@Composable
fun RecurringScreen(vm: MizanViewModel, onNew: () -> Unit, onEdit: (Int) -> Unit) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<RecurringRow>?>(null) }
    var tab by remember { mutableStateOf(0) }
    var deleteId by remember { mutableStateOf<Int?>(null) }
    val scope = rememberCoroutineScope()
    val tabs = listOf("All", "Invoices", "Bills", "Expenses")

    suspend fun reload() {
        ApiClient.call { vm.api().recurring() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    LaunchedEffect(Unit) { reload() }

    Scaffold(containerColor = c.background, floatingActionButton = {
        FloatingActionButton(onClick = onNew, containerColor = c.green, contentColor = c.ink) { Icon(Icons.Filled.Add, null) }
    }) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            Spacer(Modifier.height(8.dp))
            MizanButton("Run due now", {
                scope.launch { ApiClient.call { vm.api().runDueRecurring() }.fold(onSuccess = { vm.showToast(it.str("message").ifBlank { "Done." }); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
            }, Modifier.fillMaxWidth(), kind = BtnKind.Ghost)
            Spacer(Modifier.height(10.dp))
            MizanDropdown("Type", tabs[tab], tabs, { tab = it })
            Spacer(Modifier.height(10.dp))
            val list = rows
            if (list == null) LoadingBox() else {
                val shown = list.filter {
                    tab == 0 || (tab == 1 && it.type == "invoice") || (tab == 2 && it.type == "bill") || (tab == 3 && it.type == "expense")
                }
                if (shown.isEmpty()) MizanEmptyState(Icons.Filled.Repeat, "No profiles here", "Create a recurring profile with the + button.")
                else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    items(shown) { p ->
                        MizanCard(Modifier.clickable { p.id?.let(onEdit) }) {
                            Column(verticalArrangement = Arrangement.spacedBy(5.dp)) {
                                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                    Text(p.name ?: "", fontWeight = FontWeight.Bold, color = c.ink)
                                    StatusChip(p.status ?: "")
                                }
                                Text("${p.typeLabel} · ${p.frequencyLabel} · next ${p.nextRunOn ?: "-"}", color = c.inkSoft, fontSize = 12.sp)
                                Text("${p.contact ?: p.paidTo ?: ""} · done ${p.occurrencesDone ?: 0}${p.occurrencesLimit?.let { " of $it" } ?: ""} · last ${p.lastDocument ?: "-"}", color = c.inkSoft, fontSize = 12.sp)
                                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp, Alignment.End)) {
                                    MizanOutlineButton("Delete", { deleteId = p.id }, kind = BtnKind.Danger)
                                    if (p.status == "Active") {
                                        MizanOutlineButton("Pause", {
                                            scope.launch { ApiClient.call { vm.api().pauseRecurring(p.id ?: 0) }.fold(onSuccess = { reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                                        })
                                        MizanOutlineButton("Generate now", {
                                            scope.launch { ApiClient.call { vm.api().generateRecurring(p.id ?: 0) }.fold(onSuccess = { vm.showToast(it.str("message").ifBlank { "Generated." }); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                                        }, kind = BtnKind.Confirm)
                                    } else if (p.status == "Paused") {
                                        MizanOutlineButton("Resume", {
                                            scope.launch { ApiClient.call { vm.api().resumeRecurring(p.id ?: 0) }.fold(onSuccess = { reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                                        }, kind = BtnKind.Confirm)
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
    MizanConfirmDialog(deleteId != null, "Are you sure?", "Delete this profile? Generated documents are kept.", "Yes, delete",
        onConfirm = {
            val id = deleteId; deleteId = null
            if (id != null) scope.launch { ApiClient.call { vm.api().deleteRecurring(id) }.fold(onSuccess = { vm.showToast("Deleted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
        }, onDismiss = { deleteId = null })
}

@Composable
fun RecurringFormScreen(vm: MizanViewModel, editingId: Int?, onDone: () -> Unit) {
    val c = MizanTheme.colors
    var name by remember { mutableStateOf("") }
    var typeIdx by remember { mutableStateOf(0) }
    var contacts by remember { mutableStateOf<List<ContactRow>>(emptyList()) }
    var contactIdx by remember { mutableStateOf(0) }
    var paidTo by remember { mutableStateOf("") }
    var gross by remember { mutableStateOf("") }
    var unitIdx by remember { mutableStateOf(2) }
    var every by remember { mutableStateOf("1") }
    var startsOn by remember { mutableStateOf(java.time.LocalDate.now().toString()) }
    var limit by remember { mutableStateOf("") }
    val lines = remember { mutableStateListOf(LineState()) }
    var taxes by remember { mutableStateOf<List<TaxRow>>(emptyList()) }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    val types = listOf("invoice", "bill", "expense")
    val units = listOf("day", "week", "month", "year")

    LaunchedEffect(typeIdx) {
        ApiClient.call { vm.api().contacts() }.onSuccess { resp ->
            contacts = (resp.data ?: emptyList()).filter { if (types[typeIdx] == "invoice") it.type == "Customer" else it.type == "Supplier" }
        }
        ApiClient.call { vm.api().taxes() }.onSuccess { taxes = it.data ?: emptyList() }
    }

    var pendingContactId by remember { mutableStateOf<Int?>(null) }
    LaunchedEffect(editingId) {
        if (editingId != null) {
            ApiClient.call { vm.api().recurring() }.onSuccess { resp ->
                val row = (resp.data ?: emptyList()).firstOrNull { it.id == editingId } ?: return@onSuccess
                name = row.name ?: ""
                typeIdx = types.indexOf(row.type ?: "").coerceAtLeast(0)
                paidTo = row.paidTo ?: ""
                gross = row.grossAmount?.toString() ?: ""
                unitIdx = units.indexOf(row.frequencyUnit ?: "").coerceAtLeast(0)
                every = (row.frequencyEvery ?: 1).toString()
                startsOn = row.startsOn ?: startsOn
                limit = row.occurrencesLimit?.toString() ?: ""
                pendingContactId = row.contactId
                val rowLines = row.lines ?: emptyList()
                if (rowLines.isNotEmpty()) {
                    lines.clear()
                    rowLines.forEach { l ->
                        lines.add(LineState(null, l.str("description"), l.str("quantity").ifBlank { "1" }, l.str("rate"), "0",
                            if (l.has("tax_id") && !l.get("tax_id").isJsonNull) l.int("tax_id") else null))
                    }
                }
            }
        }
    }
    LaunchedEffect(contacts, pendingContactId) {
        val target = pendingContactId ?: return@LaunchedEffect
        val idx = contacts.indexOfFirst { it.id == target }
        if (idx >= 0) contactIdx = idx
    }

    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(if (editingId != null) "Edit recurring profile" else "New recurring profile", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(name, { name = it }, "Profile name")
        MizanDropdown("Type", types[typeIdx].replaceFirstChar { it.uppercase() }, types.map { it.replaceFirstChar { ch -> ch.uppercase() } }, { typeIdx = it })
        if (types[typeIdx] == "expense") {
            MizanTextField(paidTo, { paidTo = it }, "Paid to")
            MizanTextField(gross, { gross = it }, "Amount (incl. VAT)", numeric = true)
        } else {
            MizanDropdown(if (types[typeIdx] == "invoice") "Customer" else "Supplier", contacts.getOrNull(contactIdx)?.name ?: "", contacts.map { it.name ?: "" }, { contactIdx = it })
            Text("Lines", fontWeight = FontWeight.Bold, color = c.ink)
            lines.forEachIndexed { idx, line ->
                MizanCard {
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        MizanTextField(line.description, { lines[idx] = line.copy(description = it) }, "Description")
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            Column(Modifier.weight(1f)) { MizanTextField(line.quantity, { lines[idx] = line.copy(quantity = it) }, "Qty", numeric = true) }
                            Column(Modifier.weight(1f)) { MizanTextField(line.rate, { lines[idx] = line.copy(rate = it) }, "Rate", numeric = true) }
                        }
                        MizanDropdown("Tax", taxes.firstOrNull { it.id == line.taxId }?.name ?: "No tax", listOf("No tax") + taxes.map { "${it.name} (${it.rate}%)" }, { sel ->
                            lines[idx] = line.copy(taxId = if (sel == 0) null else taxes[sel - 1].id)
                        })
                    }
                }
            }
            MizanButton("Add line", { lines.add(LineState()) }, Modifier.fillMaxWidth(), kind = BtnKind.Ghost)
        }
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Column(Modifier.weight(1f)) { MizanTextField(every, { every = it }, "Every", numeric = true) }
            Column(Modifier.weight(1f)) { MizanDropdown("Unit", units[unitIdx], units, { unitIdx = it }) }
        }
        MizanDateField(startsOn, { startsOn = it }, "Start date")
        MizanTextField(limit, { limit = it }, "Run limit (optional)", numeric = true)
        MizanButton("Save profile", {
            busy = true
            scope.launch {
                val body = JsonObject()
                body.addProperty("name", name)
                body.addProperty("type", types[typeIdx])
                body.addProperty("frequency_unit", units[unitIdx])
                body.addProperty("frequency_every", every.toIntOrNull() ?: 1)
                body.addProperty("starts_on", startsOn)
                body.addProperty("occurrences_limit", limit.toIntOrNull())
                if (types[typeIdx] == "expense") {
                    body.addProperty("paid_to", paidTo)
                    body.addProperty("gross_amount", gross.toDoubleOrNull() ?: 0.0)
                    body.addProperty("category", "General Expenses")
                } else {
                    body.addProperty("contact_id", contacts.getOrNull(contactIdx)?.id)
                    val arr = JsonArray()
                    lines.forEach { l ->
                        val o = JsonObject()
                        o.addProperty("description", l.description)
                        o.addProperty("quantity", l.quantity.toDoubleOrNull() ?: 1.0)
                        o.addProperty("rate", l.rate.toDoubleOrNull() ?: 0.0)
                        o.addProperty("discount_pct", 0.0)
                        o.addProperty("tax_id", l.taxId)
                        arr.add(o)
                    }
                    body.add("lines", arr)
                }
                val result = if (editingId == null) ApiClient.call { vm.api().createRecurring(body) }
                else ApiClient.call { vm.api().updateRecurring(editingId, body) }
                result.fold(
                    onSuccess = { vm.showToast(if (editingId == null) "Profile saved." else "Profile updated."); onDone() },
                    onFailure = { vm.showToast(it.message ?: "Save failed.", ok = false) })
                busy = false
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
    }
}
