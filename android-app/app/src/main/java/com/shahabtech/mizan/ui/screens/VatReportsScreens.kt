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
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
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
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.dbl
import com.shahabtech.mizan.data.int
import com.shahabtech.mizan.data.jsonOf
import com.shahabtech.mizan.data.money
import com.shahabtech.mizan.data.str
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.EmptyText
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanCard
import com.shahabtech.mizan.ui.components.MizanTextField
import com.shahabtech.mizan.ui.components.StatusChip
import kotlinx.coroutines.launch

@Composable
fun VatScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    val now = java.time.LocalDate.now()
    var start by remember { mutableStateOf(now.withDayOfMonth(1).toString()) }
    var end by remember { mutableStateOf(now.withDayOfMonth(now.lengthOfMonth()).toString()) }
    var data by remember { mutableStateOf<JsonObject?>(null) }
    var saved by remember { mutableStateOf<List<JsonObject>>(emptyList()) }
    var loading by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()

    suspend fun load() {
        loading = true
        ApiClient.call { vm.api().vatCurrent(start, end) }.fold(
            onSuccess = { data = it.data },
            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
        ApiClient.call { vm.api().vatReturns() }.fold(onSuccess = { saved = it.data ?: emptyList() }, onFailure = {})
        loading = false
    }
    LaunchedEffect(Unit) { load() }

    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState())) {
        Text("VAT Return", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Text("ZATCA boxes are computed live from the period documents.", color = c.inkSoft, fontSize = 12.sp)
        Spacer(Modifier.height(10.dp))
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Column(Modifier.weight(1f)) { MizanTextField(start, { start = it }, "Period start") }
            Column(Modifier.weight(1f)) { MizanTextField(end, { end = it }, "Period end") }
        }
        Spacer(Modifier.height(8.dp))
        MizanButton("Compute boxes", { scope.launch { load() } }, Modifier.fillMaxWidth(), loading = loading)
        Spacer(Modifier.height(12.dp))
        val d = data
        if (d != null) {
            val boxes = d.getAsJsonObject("boxes")
            if (boxes != null) {
                (1..16).forEach { n ->
                    val box = boxes.getAsJsonObject(n.toString()) ?: return@forEach
                    MizanCard {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Column(Modifier.weight(1f)) {
                                Text("Box $n · ${box.str("label")}", color = c.ink, fontSize = 12.5.sp, fontWeight = FontWeight.Medium)
                                Text("Amount ${money(box.dbl("total"))}", color = c.inkSoft, fontSize = 11.5.sp)
                            }
                            Text(money(box.dbl("vat")), fontWeight = FontWeight.SemiBold, color = c.ink)
                        }
                    }
                    Spacer(Modifier.height(7.dp))
                }
            }
            MizanCard {
                Column(verticalArrangement = Arrangement.spacedBy(3.dp)) {
                    Text("Output VAT ${money(d.dbl("output_vat"))}", color = c.ink)
                    Text("Input VAT ${money(d.dbl("input_vat"))}", color = c.ink)
                    Text("Net VAT due ${money(d.dbl("net_due"))}", fontWeight = FontWeight.Bold, color = c.ink, fontSize = 15.sp)
                }
            }
            Spacer(Modifier.height(10.dp))
            MizanButton("Save this return", {
                scope.launch {
                    ApiClient.call { vm.api().saveVatReturn(jsonOf("period_start" to start, "period_end" to end)) }.fold(
                        onSuccess = { vm.showToast("Return saved as draft."); load() },
                        onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                }
            }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm)
        }
        Spacer(Modifier.height(16.dp))
        Text("Saved returns", fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(8.dp))
        if (saved.isEmpty()) EmptyText("No saved returns yet.")
        saved.forEach { r ->
            MizanCard {
                Column(verticalArrangement = Arrangement.spacedBy(5.dp)) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("${r.str("period_start")} to ${r.str("period_end")}", fontWeight = FontWeight.Medium, color = c.ink)
                        StatusChip(r.str("status"))
                    }
                    Text("Net due ${money(r.dbl("net_due"))}", color = c.inkSoft, fontSize = 12.sp)
                    if (r.str("status") != "Filed") {
                        MizanButton("Mark as filed", {
                            scope.launch { ApiClient.call { vm.api().fileVatReturn(r.int("id")) }.fold(onSuccess = { vm.showToast("Filed. Settlement journal posted."); load() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                        }, kind = BtnKind.Confirm)
                    } else {
                        MizanButton("Reopen", {
                            scope.launch { ApiClient.call { vm.api().reopenVatReturn(r.int("id")) }.fold(onSuccess = { vm.showToast("Reopened."); load() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                        }, kind = BtnKind.Ghost)
                    }
                }
            }
            Spacer(Modifier.height(8.dp))
        }
    }
}

@Composable
fun ReportsScreen(vm: MizanViewModel, onOpen: (String) -> Unit) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<JsonObject>?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().reports() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Text("Reports", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(10.dp))
        val list = rows
        if (list == null) LoadingBox() else LazyColumn(verticalArrangement = Arrangement.spacedBy(9.dp)) {
            items(list) { r ->
                MizanCard(Modifier.clickable { onOpen(r.str("slug")) }) {
                    Text(r.str("title"), fontWeight = FontWeight.Medium, color = c.ink)
                }
            }
        }
    }
}

@Composable
fun ReportDetailScreen(vm: MizanViewModel, slug: String) {
    val c = MizanTheme.colors
    var data by remember { mutableStateOf<JsonObject?>(null) }
    LaunchedEffect(slug) {
        ApiClient.call { vm.api().report(slug) }.fold(onSuccess = { data = it.data }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState())) {
        val d = data
        if (d == null) { LoadingBox(); return@Column }
        Text(d.str("title"), fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Text(d.str("subtitle"), color = c.inkSoft, fontSize = 12.sp)
        Text("${d.str("company")} · ${d.str("period")}", color = c.inkSoft, fontSize = 11.5.sp)
        Spacer(Modifier.height(12.dp))
        val sections = d.getAsJsonArray("sections") ?: JsonArray()
        sections.forEach { s ->
            val section = s.asJsonObject
            val headers = section.getAsJsonArray("headers")?.map { it.asString } ?: emptyList()
            if (headers.isNotEmpty()) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    headers.forEach { h -> Text(h, fontWeight = FontWeight.Bold, fontSize = 12.sp, color = c.inkSoft) }
                }
            }
            val rows = section.getAsJsonArray("rows") ?: JsonArray()
            rows.forEach { r ->
                val cells = if (r.isJsonArray) r.asJsonArray.map { if (it.isJsonNull) "" else it.asString } else listOf(r.toString())
                Row(Modifier.fillMaxWidth().padding(vertical = 3.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                    cells.forEachIndexed { i, cell ->
                        Text(cell, fontSize = 12.5.sp, color = c.ink, fontWeight = if (i == cells.lastIndex && cells.size > 1) FontWeight.SemiBold else FontWeight.Normal)
                    }
                }
            }
            Spacer(Modifier.height(12.dp))
        }
    }
}
