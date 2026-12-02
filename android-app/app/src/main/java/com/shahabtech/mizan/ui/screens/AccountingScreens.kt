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
import androidx.compose.material3.Text
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Book
import androidx.compose.material.icons.filled.ReceiptLong
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.google.gson.JsonArray
import com.google.gson.JsonObject
import com.shahabtech.mizan.data.ApiClient
import com.shahabtech.mizan.data.ChartRow
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.dbl
import com.shahabtech.mizan.data.int
import com.shahabtech.mizan.data.jsonOf
import com.shahabtech.mizan.data.money
import com.shahabtech.mizan.data.str
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.EmptyText
import com.shahabtech.mizan.ui.components.MizanEmptyState
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanCard
import androidx.compose.ui.Alignment
import com.shahabtech.mizan.ui.components.MizanDropdown
import com.shahabtech.mizan.ui.components.MizanOutlineButton
import com.shahabtech.mizan.ui.components.MizanTextField
import com.shahabtech.mizan.ui.components.MizanDateField
import kotlinx.coroutines.launch

@Composable
fun AccountingScreen(vm: MizanViewModel, onOpenLedger: (Int) -> Unit, onOpenJournals: () -> Unit) {
    val c = MizanTheme.colors
    var chart by remember { mutableStateOf<List<ChartRow>?>(null) }
    var trial by remember { mutableStateOf<JsonObject?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().chart() }.fold(onSuccess = { chart = it.data ?: emptyList() }, onFailure = { chart = emptyList() })
        ApiClient.call { vm.api().trialBalance() }.fold(onSuccess = { trial = it }, onFailure = {})
    }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Spacer(Modifier.height(8.dp))
        trial?.let { t ->
            MizanCard {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                    Column(Modifier.weight(1f)) {
                        Text("Trial balance", fontWeight = FontWeight.Bold, color = c.ink)
                        Text("Debits ${money(t.dbl("total_debit"))}", color = c.inkSoft, fontSize = 12.sp)
                        Text("Credits ${money(t.dbl("total_credit"))}", color = c.inkSoft, fontSize = 12.sp)
                    }
                    Text(if (t.get("in_balance")?.asBoolean == true) "In balance" else "Out of balance", color = if (t.get("in_balance")?.asBoolean == true) c.greenDark else c.magentaDark, fontWeight = FontWeight.SemiBold, maxLines = 1, softWrap = false)
                }
            }
            Spacer(Modifier.height(10.dp))
        }
        MizanOutlineButton("Journals", onOpenJournals, Modifier.fillMaxWidth())
        Spacer(Modifier.height(12.dp))
        Text("Chart of accounts", fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(8.dp))
        val list = chart
        if (list == null) LoadingBox() else if (list.isEmpty()) MizanEmptyState(Icons.Filled.Book, "No accounts yet")
        else LazyColumn(verticalArrangement = Arrangement.spacedBy(9.dp)) {
            items(list) { a ->
                MizanCard(Modifier.clickable { a.id?.let(onOpenLedger) }) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Column(Modifier.weight(1f)) {
                            Text(a.name ?: "", fontWeight = FontWeight.Medium, color = c.ink)
                            Text(a.type ?: "", color = c.inkSoft, fontSize = 11.5.sp)
                        }
                        Text(money(kotlin.math.abs(a.balance)), fontWeight = FontWeight.SemiBold, color = c.ink)
                    }
                }
            }
        }
    }
}

@Composable
fun LedgerScreen(vm: MizanViewModel, accountId: Int) {
    val c = MizanTheme.colors
    var data by remember { mutableStateOf<JsonObject?>(null) }
    LaunchedEffect(accountId) {
        ApiClient.call { vm.api().ledger(accountId) }.fold(onSuccess = { data = it }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
    }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        val account = data?.getAsJsonObject("account")
        Text(account?.str("name") ?: "Ledger", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Text(account?.str("type") ?: "", color = c.inkSoft, fontSize = 12.sp)
        Spacer(Modifier.height(10.dp))
        if (data == null) { LoadingBox(); return@Column }
        val rows = data!!.getAsJsonArray("data") ?: JsonArray()
        if (rows.size() == 0) { MizanEmptyState(Icons.Filled.ReceiptLong, "No entries yet"); return@Column }
        LazyColumn(verticalArrangement = Arrangement.spacedBy(9.dp)) {
            items(rows.map { it.asJsonObject }) { r ->
                MizanCard {
                    Column {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("${r.str("date")} · ${r.str("entry")}", fontWeight = FontWeight.Medium, color = c.ink)
                            Text(money(r.dbl("balance")), fontWeight = FontWeight.SemiBold, color = c.ink)
                        }
                        Text(r.str("description"), color = c.inkSoft, fontSize = 12.sp)
                        Text("Dr ${money(r.dbl("debit"))} · Cr ${money(r.dbl("credit"))}", color = c.inkSoft, fontSize = 11.5.sp)
                    }
                }
            }
        }
    }
}

@Composable
fun JournalsScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var entries by remember { mutableStateOf<List<JsonObject>?>(null) }
    var chart by remember { mutableStateOf<List<ChartRow>>(emptyList()) }
    var date by remember { mutableStateOf(java.time.LocalDate.now().toString()) }
    var description by remember { mutableStateOf("") }
    val lines = remember { mutableStateListOf(Pair(0, Pair("", ""))) } // accountIdx, (debit, credit)
    var deleteId by remember { mutableStateOf<Int?>(null) }
    val scope = rememberCoroutineScope()

    suspend fun reload() {
        ApiClient.call { vm.api().journals() }.fold(onSuccess = { entries = (it.data ?: emptyList()) }, onFailure = { entries = emptyList() })
    }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().chart() }.onSuccess { chart = it.data ?: emptyList() }
        reload()
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState())) {
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("New manual journal", fontWeight = FontWeight.SemiBold, color = c.ink)
                MizanDateField(date, { date = it }, "Date")
                MizanTextField(description, { description = it }, "Description")
                lines.forEachIndexed { idx, line ->
                    MizanDropdown("Account", chart.getOrNull(line.first)?.name ?: "", chart.map { it.name ?: "" }, { sel -> lines[idx] = sel to line.second })
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        Column(Modifier.weight(1f)) { MizanTextField(line.second.first, { v -> lines[idx] = line.first to (v to line.second.second) }, "Debit", numeric = true) }
                        Column(Modifier.weight(1f)) { MizanTextField(line.second.second, { v -> lines[idx] = line.first to (line.second.first to v) }, "Credit", numeric = true) }
                    }
                }
                MizanButton("Add line", { lines.add(0 to ("" to "")) }, Modifier.fillMaxWidth(), kind = BtnKind.Ghost)
                MizanButton("Save journal", {
                    scope.launch {
                        val arr = JsonArray()
                        lines.forEach { l ->
                            val acc = chart.getOrNull(l.first) ?: return@forEach
                            val o = JsonObject()
                            o.addProperty("account_id", acc.id)
                            o.addProperty("debit", l.second.first.toDoubleOrNull() ?: 0.0)
                            o.addProperty("credit", l.second.second.toDoubleOrNull() ?: 0.0)
                            arr.add(o)
                        }
                        val body = JsonObject()
                        body.addProperty("date", date)
                        body.addProperty("description", description)
                        body.add("lines", arr)
                        ApiClient.call { vm.api().createJournal(body) }.fold(
                            onSuccess = { vm.showToast("Journal saved."); reload() },
                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                    }
                }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm)
            }
        }
        Spacer(Modifier.height(12.dp))
        val list = entries
        if (list == null) LoadingBox() else LazyColumn(Modifier.height(420.dp), verticalArrangement = Arrangement.spacedBy(9.dp)) {
            items(list) { e ->
                MizanCard {
                    Column {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("${e.str("number")} · ${e.str("date")}", fontWeight = FontWeight.Bold, color = c.ink)
                            Text(money(e.dbl("total")), fontWeight = FontWeight.SemiBold, color = c.ink)
                        }
                        Text("${e.str("source")} · ${e.str("description")}", color = c.inkSoft, fontSize = 12.sp)
                        if (e.str("source") == "manual") {
                            MizanButton("Delete", { deleteId = e.int("id") }, kind = BtnKind.Danger)
                        }
                    }
                }
            }
        }
    }
    com.shahabtech.mizan.ui.components.MizanConfirmDialog(deleteId != null, "Are you sure?", "Delete this manual journal?", "Yes, delete",
        onConfirm = {
            val id = deleteId; deleteId = null
            if (id != null) scope.launch { ApiClient.call { vm.api().deleteJournal(id) }.fold(onSuccess = { vm.showToast("Deleted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
        }, onDismiss = { deleteId = null })
}
