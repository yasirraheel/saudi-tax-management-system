package com.shahabtech.mizan.ui.screens

import androidx.compose.foundation.background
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
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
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
import com.shahabtech.mizan.ui.components.MizanDateField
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
        Text("ZATCA boxes are computed live from the period documents.", color = c.inkSoft, fontSize = 12.sp)
        Spacer(Modifier.height(10.dp))
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Column(Modifier.weight(1f)) { MizanDateField(start, { start = it }, "Period start") }
            Column(Modifier.weight(1f)) { MizanDateField(end, { end = it }, "Period end") }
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
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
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
        val list = rows
        if (list == null) LoadingBox() else {
            val grouped = list.groupBy { it.str("folder").ifBlank { "Reports" } }
            LazyColumn(verticalArrangement = Arrangement.spacedBy(9.dp)) {
                grouped.forEach { (folder, folderRows) ->
                    item {
                        Text(folder, fontWeight = FontWeight.Bold, color = c.ink, fontSize = 15.sp, modifier = Modifier.padding(top = 8.dp, bottom = 2.dp))
                    }
                    items(folderRows) { r ->
                        val available = r.get("available")?.takeIf { !it.isJsonNull }?.asBoolean ?: true
                        MizanCard(if (available) Modifier.clickable { onOpen(r.str("slug")) } else Modifier) {
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                Text(r.str("title"), fontWeight = FontWeight.Medium, color = if (available) c.ink else c.inkSoft)
                                if (!available) StatusChip("Not available yet")
                            }
                        }
                    }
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
        // One compact info card at the top instead of loose lines of text.
        MizanCard {
            Text(d.str("title"), fontSize = 16.sp, fontWeight = FontWeight.Bold, color = c.ink)
            if (d.str("subtitle").isNotBlank()) {
                Spacer(Modifier.height(3.dp))
                Text(d.str("subtitle"), color = c.inkSoft, fontSize = 12.sp, maxLines = 2, overflow = TextOverflow.Ellipsis)
            }
            Spacer(Modifier.height(9.dp))
            Box(Modifier.fillMaxWidth().height(1.dp).background(c.border))
            Spacer(Modifier.height(9.dp))
            Row(Modifier.fillMaxWidth()) {
                Text(d.str("company"), color = c.inkSoft, fontSize = 11.5.sp, maxLines = 1, overflow = TextOverflow.Ellipsis, modifier = Modifier.weight(1f))
                Text(d.str("period"), color = c.inkSoft, fontSize = 11.5.sp, maxLines = 1, softWrap = false)
            }
        }
        Spacer(Modifier.height(14.dp))
        val sections = d.getAsJsonArray("sections") ?: JsonArray()
        if (sections.size() == 0) EmptyText("No data for this report yet.")
        sections.forEach { s -> ReportSection(s.asJsonObject) }
    }
}

/** One report section: a proper aligned table for up to 4 columns, categorized cards for wider data. */
@Composable
private fun ReportSection(section: JsonObject) {
    val c = MizanTheme.colors
    val heading = section.str("heading")
    val headers = section.getAsJsonArray("headers")?.map { it.asString } ?: emptyList()
    val rawRows = section.getAsJsonArray("rows") ?: JsonArray()
    // A trailing "b" in a row is the API's bold/total flag, never a visible cell.
    val rows: List<Pair<List<String>, Boolean>> = rawRows.map { r ->
        val cells = if (r.isJsonArray) r.asJsonArray.map { if (it.isJsonNull) "" else it.asString } else listOf(r.toString())
        val bold = cells.lastOrNull() == "b"
        (if (bold) cells.dropLast(1) else cells) to bold
    }
    if (heading.isNotBlank()) {
        Text(heading, fontSize = 14.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(8.dp))
    }
    if (rows.isEmpty()) {
        EmptyText("No entries.")
    } else if (headers.size <= 4) {
        ReportTable(headers, rows)
    } else {
        ReportCards(headers, rows)
    }
    Spacer(Modifier.height(16.dp))
}

private fun isMoneyCell(s: String): Boolean =
    s.startsWith("SAR") || s.matches(Regex("^-?[\\d,]+(\\.\\d+)?%?$"))

private fun isNumericColumn(index: Int, rows: List<Pair<List<String>, Boolean>>): Boolean {
    if (index == 0) return false
    val cells = rows.map { it.first.getOrElse(index) { "" } }.filter { it.isNotBlank() }
    return cells.isNotEmpty() && cells.count { isMoneyCell(it) } * 2 >= cells.size
}

@Composable
private fun ReportTable(headers: List<String>, rows: List<Pair<List<String>, Boolean>>) {
    val c = MizanTheme.colors
    val cols = maxOf(headers.size, rows.maxOfOrNull { it.first.size } ?: 0)
    if (cols == 0) return
    fun colWeight(i: Int): Float = if (i == 0) 1.5f else 1f
    MizanCard {
        if (headers.any { it.isNotBlank() }) {
            Row(Modifier.fillMaxWidth()) {
                for (i in 0 until cols) {
                    Text(
                        headers.getOrElse(i) { "" },
                        fontWeight = FontWeight.Bold, fontSize = 11.5.sp, color = c.inkSoft,
                        maxLines = 1, softWrap = false, overflow = TextOverflow.Ellipsis,
                        textAlign = if (isNumericColumn(i, rows)) TextAlign.End else TextAlign.Start,
                        modifier = Modifier.weight(colWeight(i)).padding(horizontal = 4.dp)
                    )
                }
            }
            Spacer(Modifier.height(8.dp))
            Box(Modifier.fillMaxWidth().height(1.dp).background(c.border))
        }
        rows.forEachIndexed { idx, (cells, bold) ->
            if (bold && idx > 0) {
                Spacer(Modifier.height(6.dp))
                Box(Modifier.fillMaxWidth().height(1.dp).background(c.border))
            }
            Row(
                Modifier.fillMaxWidth().padding(vertical = if (bold) 8.dp else 6.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                for (i in 0 until cols) {
                    val numeric = isNumericColumn(i, rows)
                    Text(
                        cells.getOrElse(i) { "" },
                        fontSize = 12.5.sp, color = c.ink,
                        fontWeight = if (bold || numeric) FontWeight.SemiBold else FontWeight.Normal,
                        maxLines = if (i == 0) 2 else 1, softWrap = i == 0, overflow = TextOverflow.Ellipsis,
                        textAlign = if (numeric) TextAlign.End else TextAlign.Start,
                        modifier = Modifier.weight(colWeight(i)).padding(horizontal = 4.dp)
                    )
                }
            }
        }
    }
}

@Composable
private fun ReportCards(headers: List<String>, rows: List<Pair<List<String>, Boolean>>) {
    val c = MizanTheme.colors
    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        rows.forEach { (cells, bold) ->
            MizanCard {
                Text(
                    cells.getOrElse(0) { "" },
                    fontWeight = FontWeight.Bold, fontSize = 13.5.sp, color = c.ink,
                    maxLines = 2, overflow = TextOverflow.Ellipsis
                )
                Spacer(Modifier.height(6.dp))
                val last = maxOf(headers.size, cells.size)
                for (i in 1 until last) {
                    val label = headers.getOrElse(i) { "" }
                    val value = cells.getOrElse(i) { "" }
                    if (label.isBlank() && value.isBlank()) continue
                    Row(Modifier.fillMaxWidth().padding(vertical = 2.dp)) {
                        Text(label, color = c.inkSoft, fontSize = 12.sp, maxLines = 1, softWrap = false)
                        Text(
                            value, color = c.ink, fontSize = 12.5.sp,
                            fontWeight = if (bold) FontWeight.Bold else FontWeight.SemiBold,
                            maxLines = 2, overflow = TextOverflow.Ellipsis,
                            textAlign = TextAlign.End,
                            modifier = Modifier.weight(1f).padding(start = 12.dp)
                        )
                    }
                }
            }
        }
    }
}
