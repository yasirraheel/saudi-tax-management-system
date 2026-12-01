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
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.google.gson.JsonObject
import com.shahabtech.mizan.data.ApiClient
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.dbl
import com.shahabtech.mizan.data.int
import com.shahabtech.mizan.data.compactMoney
import com.shahabtech.mizan.data.money
import com.shahabtech.mizan.data.str
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.KpiCard
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanCard
import com.shahabtech.mizan.ui.components.MizanDropdown
import com.shahabtech.mizan.ui.components.StatusChip

@Composable
fun DashboardScreen(vm: MizanViewModel, onOpenInvoice: (String) -> Unit) {
    val c = MizanTheme.colors
    val periods = listOf("month", "quarter", "year", "all")
    val periodLabels = listOf("This month", "This quarter", "This year", "All time")
    var periodIdx by remember { mutableStateOf(1) }
    var data by remember { mutableStateOf<JsonObject?>(null) }
    var loading by remember { mutableStateOf(true) }

    LaunchedEffect(periodIdx) {
        loading = true
        ApiClient.call { vm.api().dashboard(periods[periodIdx]) }.fold(
            onSuccess = { data = it.data; loading = false },
            onFailure = { vm.showToast(it.message ?: "Failed to load.", ok = false); loading = false }
        )
    }

    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Text(vm.session.value.companyName.ifBlank { "Dashboard" }, fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Text("Welcome, ${vm.session.value.userName}", color = c.inkSoft, fontSize = 13.sp)
        Spacer(Modifier.height(12.dp))
        MizanDropdown("Period", periodLabels[periodIdx], periodLabels, { periodIdx = it })
        Spacer(Modifier.height(14.dp))
        if (loading) {
            LoadingBox()
            return@Column
        }
        val d = data ?: return@Column
        LazyColumn(verticalArrangement = Arrangement.spacedBy(12.dp)) {
            item {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                    KpiCard("Sales", compactMoney(d.dbl("sales")), Modifier.weight(1f), accent = c.green)
                    KpiCard("Purchases", compactMoney(d.dbl("purchases")), Modifier.weight(1f), accent = c.blue)
                }
            }
            item {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                    KpiCard("Expenses", compactMoney(d.dbl("expenses")), Modifier.weight(1f), accent = c.gold)
                    KpiCard("Receivables", compactMoney(d.dbl("receivables")), Modifier.weight(1f), accent = c.lime)
                }
            }
            item {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                    KpiCard("Payables", compactMoney(d.dbl("payables")), Modifier.weight(1f), accent = c.magentaSoft)
                    KpiCard("Drafts", "${d.int("draft_invoices")} inv · ${d.int("draft_bills")} bills", Modifier.weight(1f), accent = c.blueSoft)
                }
            }
            item {
                Text("Recent invoices", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = c.ink)
            }
            val recent = d.getAsJsonArray("recent_invoices") ?: com.google.gson.JsonArray()
            items(recent.map { it.asJsonObject }) { inv ->
                MizanCard(Modifier.clickable { onOpenInvoice(inv.str("number")) }) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Column {
                            Text(inv.str("number"), fontWeight = FontWeight.Bold, color = c.ink)
                            Text(inv.str("contact"), color = c.inkSoft, fontSize = 12.sp)
                        }
                        Column(horizontalAlignment = androidx.compose.ui.Alignment.End) {
                            Text(money(inv.dbl("gross")), fontWeight = FontWeight.SemiBold, color = c.ink)
                            StatusChip(inv.str("status"))
                        }
                    }
                }
            }
        }
    }
}
