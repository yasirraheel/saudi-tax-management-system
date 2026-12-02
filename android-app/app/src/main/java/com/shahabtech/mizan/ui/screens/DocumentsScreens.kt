package com.shahabtech.mizan.ui.screens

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
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.Description
import androidx.compose.material3.FloatingActionButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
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
import com.shahabtech.mizan.data.Doc
import com.shahabtech.mizan.data.ItemRow
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.TaxRow
import com.shahabtech.mizan.data.jsonOf
import com.shahabtech.mizan.data.money
import com.shahabtech.mizan.data.str
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.EmptyText
import com.shahabtech.mizan.ui.components.MizanEmptyState
import com.shahabtech.mizan.ui.components.LifecycleStepper
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanCard
import com.shahabtech.mizan.ui.components.MizanConfirmDialog
import com.shahabtech.mizan.ui.components.MizanDropdown
import com.shahabtech.mizan.ui.components.MizanTextField
import com.shahabtech.mizan.ui.components.MizanDateField
import com.shahabtech.mizan.ui.components.StatusChip
import kotlinx.coroutines.launch

/** One config per document kind; the three screens below serve all six kinds. */
data class DocKind(
    val key: String,
    val title: String,
    val partyLabel: String,
    val hasDueDate: Boolean = true,
    val hasPayments: Boolean = false,
    val isCredit: Boolean = false
)

val DocKinds = mapOf(
    "invoice" to DocKind("invoice", "Invoices", "Customer", hasPayments = true),
    "bill" to DocKind("bill", "Bills", "Supplier", hasPayments = true),
    "credit" to DocKind("credit", "Credit Notes", "Customer", hasDueDate = false, isCredit = true),
    "vendorcredit" to DocKind("vendorcredit", "Vendor Credits", "Supplier", hasDueDate = false, isCredit = true),
    "quote" to DocKind("quote", "Quotes", "Customer", hasDueDate = false),
    "challan" to DocKind("challan", "Delivery Challans", "Customer", hasDueDate = false)
)

private suspend fun loadDocs(vm: MizanViewModel, kind: String): List<Doc> {
    val api = vm.api()
    val resp = when (kind) {
        "invoice" -> api.invoices()
        "bill" -> api.bills()
        "credit" -> api.creditNotes()
        "vendorcredit" -> api.vendorCredits()
        "quote" -> api.quotes()
        else -> api.challans()
    }
    return resp.data ?: emptyList()
}

private suspend fun loadDoc(vm: MizanViewModel, kind: String, number: String): Doc? {
    val api = vm.api()
    val resp = when (kind) {
        "invoice" -> api.invoice(number)
        "bill" -> api.bill(number)
        "credit" -> api.creditNote(number)
        "vendorcredit" -> api.vendorCredit(number)
        "quote" -> api.quote(number)
        else -> api.challan(number)
    }
    return resp.data
}

@Composable
fun DocListScreen(vm: MizanViewModel, kind: String, onOpen: (String) -> Unit, onNew: () -> Unit) {
    val cfg = DocKinds.getValue(kind)
    val c = MizanTheme.colors
    var docs by remember { mutableStateOf<List<Doc>?>(null) }
    var query by remember { mutableStateOf("") }
    LaunchedEffect(kind) {
        ApiClient.call { loadDocs(vm, kind) }.fold(
            onSuccess = { docs = it },
            onFailure = { vm.showToast(it.message ?: "Failed to load.", ok = false); docs = emptyList() }
        )
    }
    Scaffold(
        containerColor = c.background,
        floatingActionButton = {
            FloatingActionButton(onClick = onNew, containerColor = c.green, contentColor = c.ink) {
                Icon(Icons.Filled.Add, contentDescription = "New")
            }
        }
    ) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            MizanTextField(query, { query = it }, "Search number or ${cfg.partyLabel.lowercase()}")
            Spacer(Modifier.height(10.dp))
            val list = docs
            if (list == null) {
                LoadingBox()
            } else {
                val shown = list.filter {
                    query.isBlank() || (it.number ?: "").contains(query, true) || (it.contact ?: "").contains(query, true)
                }
                if (shown.isEmpty()) {
                    MizanEmptyState(Icons.Filled.Description, "Nothing here yet", "Tap + to create the first one.")
                } else {
                    LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        items(shown) { doc ->
                            MizanCard(Modifier.clickable { onOpen(doc.number ?: "") }) {
                                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                    Column(Modifier.weight(1f)) {
                                        Text(doc.number ?: "", fontWeight = FontWeight.Bold, color = c.ink)
                                        Text("${doc.contact ?: ""} · ${doc.date ?: ""}", color = c.inkSoft, fontSize = 12.sp)
                                    }
                                    Column(horizontalAlignment = Alignment.End) {
                                        Text(money(doc.gross), fontWeight = FontWeight.SemiBold, color = c.ink)
                                        StatusChip(doc.displayStatus ?: doc.status ?: "")
                                    }
                                }
                                if (doc.balanceDue != null && doc.balanceDue > 0) {
                                    Text("Balance due ${money(doc.balanceDue)}", color = c.magentaDark, fontSize = 12.sp)
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun DocDetailScreen(
    vm: MizanViewModel,
    kind: String,
    number: String,
    onEdit: () -> Unit,
    onBack: () -> Unit,
    onOpenDoc: (String, String) -> Unit
) {
    val cfg = DocKinds.getValue(kind)
    val c = MizanTheme.colors
    var doc by remember { mutableStateOf<Doc?>(null) }
    var confirmDelete by remember { mutableStateOf(false) }
    var busy by remember { mutableStateOf(false) }
    var payAmount by remember { mutableStateOf("") }
    var payModeIdx by remember { mutableStateOf(1) }
    var payDate by remember { mutableStateOf(java.time.LocalDate.now().toString()) }
    var bankAccounts by remember { mutableStateOf<List<com.shahabtech.mizan.data.BankAccountRow>>(emptyList()) }
    var bankIdx by remember { mutableStateOf(0) }
    val payModes = listOf("Cash", "Bank Transfer", "Card", "Cheque")
    val scope = rememberCoroutineScope()

    suspend fun reload() {
        ApiClient.call { loadDoc(vm, kind, number) }.fold(
            onSuccess = { doc = it },
            onFailure = { vm.showToast(it.message ?: "Failed to load.", ok = false) }
        )
    }
    LaunchedEffect(number) {
        reload()
        ApiClient.call { vm.api().bankAccounts() }.onSuccess { bankAccounts = it.data ?: emptyList() }
    }

    fun act(label: String, block: suspend () -> String) {
        busy = true
        scope.launch {
            ApiClient.call { block() }.fold(
                onSuccess = { vm.showToast(it); reload() },
                onFailure = { vm.showToast(it.message ?: "Action failed.", ok = false) }
            )
            busy = false
        }
    }

    val d = doc
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState())) {
        if (d == null) {
            LoadingBox()
            return@Column
        }
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
            Column {
                Text(d.number ?: "", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
                Text("${d.contact ?: ""} · ${d.date ?: ""}", color = c.inkSoft, fontSize = 12.5.sp)
            }
            StatusChip(d.displayStatus ?: d.status ?: "")
        }
        Spacer(Modifier.height(12.dp))
        LifecycleStepper(kind, d.status, d.displayStatus)
        Spacer(Modifier.height(12.dp))
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(5.dp)) {
                (d.lines ?: emptyList()).forEach { line ->
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Column(Modifier.weight(1f)) {
                            Text(line.item ?: line.description ?: "", color = c.ink, fontSize = 13.5.sp)
                            Text("${line.quantity} x ${money(line.rate)} · ${line.taxName ?: ""}", color = c.inkSoft, fontSize = 11.5.sp)
                        }
                        Text(money(line.total), color = c.ink, fontWeight = FontWeight.Medium)
                    }
                }
                Spacer(Modifier.height(4.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Net", color = c.inkSoft); Text(money(d.net), color = c.ink)
                }
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("VAT", color = c.inkSoft); Text(money(d.vat), color = c.ink)
                }
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Total", fontWeight = FontWeight.Bold, color = c.ink)
                    Text(money(d.gross), fontWeight = FontWeight.Bold, color = c.ink)
                }
                if (d.balanceDue != null) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Balance due", color = c.magentaDark, fontWeight = FontWeight.SemiBold)
                        Text(money(d.balanceDue), color = c.magentaDark, fontWeight = FontWeight.SemiBold)
                    }
                }
            }
        }
        if (cfg.hasPayments && (d.balanceDue ?: 0.0) > 0 && d.status != "Draft") {
            Spacer(Modifier.height(12.dp))
            MizanCard {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text("Record payment", fontWeight = FontWeight.Bold, color = c.ink)
                    MizanTextField(payAmount, { payAmount = it }, "Amount (max ${money(d.balanceDue ?: 0.0)})", numeric = true)
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        Box(Modifier.weight(1f)) { MizanDropdown("Mode", payModes[payModeIdx], payModes, { payModeIdx = it }) }
                        Box(Modifier.weight(1f)) { MizanDateField(payDate, { payDate = it }, "Date") }
                    }
                    MizanDropdown("Bank account", if (bankIdx == 0) "None" else bankAccounts.getOrNull(bankIdx - 1)?.bankName ?: "None", listOf("None") + bankAccounts.map { it.bankName ?: "" }, { bankIdx = it })
                    MizanButton("Save payment", {
                        busy = true
                        scope.launch {
                            val body = jsonOf(
                                "document" to "${if (kind == "invoice") "invoice" else "bill"}:${d.id}",
                                "amount" to (payAmount.toDoubleOrNull() ?: 0.0), "date" to payDate,
                                "mode" to payModes[payModeIdx],
                                "bank_account_id" to if (bankIdx == 0) null else bankAccounts.getOrNull(bankIdx - 1)?.id
                            )
                            ApiClient.call { vm.api().createPayment(body) }.fold(
                                onSuccess = { vm.showToast("Payment recorded."); payAmount = ""; reload() },
                                onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                            busy = false
                        }
                    }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
                }
            }
        }
        if (d.fatoora != null) {
            Spacer(Modifier.height(12.dp))
            MizanCard {
                Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Text("Fatoora e-invoicing", fontWeight = FontWeight.Bold, color = c.ink)
                        StatusChip(d.fatoora.status ?: "")
                    }
                    Text("UUID ${d.fatoora.uuid ?: ""}", color = c.inkSoft, fontSize = 11.sp)
                    Text("ICV ${d.fatoora.icv ?: 0}", color = c.inkSoft, fontSize = 11.sp)
                    if (d.fatoora.status != "Cleared" && d.fatoora.status != "Reported") {
                        MizanButton("Send to ZATCA", {
                            act("Send") {
                                val r = if (kind == "invoice") vm.api().sendInvoice(number) else vm.api().sendCreditNote(number)
                                r.str("message").ifBlank { "Sent." }
                            }
                        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
                    }
                }
            }
        }
        Spacer(Modifier.height(14.dp))
        // Context actions, same set as the web detail pages
        Column(verticalArrangement = Arrangement.spacedBy(9.dp)) {
            when (kind) {
                "invoice" -> {
                    if (d.status == "Draft") {
                        MizanButton("Mark as sent", { act("Mark sent") { vm.api().markInvoiceSent(number); "Invoice marked as sent." } }, Modifier.fillMaxWidth(), loading = busy)
                    }
                    if (d.status != "Draft") {
                        MizanButton("Email invoice", { act("Email") { vm.api().emailInvoice(number).str("message").ifBlank { "Invoice emailed." } } }, Modifier.fillMaxWidth(), kind = BtnKind.Ghost, loading = busy)
                    }
                    MizanButton("Edit", onEdit, Modifier.fillMaxWidth(), kind = BtnKind.Ghost)
                }
                "bill" -> {
                    if (d.status == "Draft") {
                        MizanButton("Mark as open", { act("Mark open") { vm.api().markBillOpen(number); "Bill marked as open." } }, Modifier.fillMaxWidth(), loading = busy)
                    }
                    MizanButton("Edit", onEdit, Modifier.fillMaxWidth(), kind = BtnKind.Ghost)
                }
                "quote" -> {
                    if (d.status == "Draft") MizanButton("Mark as sent", { act("Sent") { vm.api().quoteAction(number, "mark-sent"); "Quote marked as sent." } }, Modifier.fillMaxWidth(), loading = busy)
                    if (d.status == "Sent" || d.status == "Draft") {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(9.dp)) {
                            MizanButton("Accept", { act("Accept") { vm.api().quoteAction(number, "accept"); "Quote accepted." } }, Modifier.weight(1f), kind = BtnKind.Confirm, loading = busy)
                            MizanButton("Decline", { act("Decline") { vm.api().quoteAction(number, "decline"); "Quote declined." } }, Modifier.weight(1f), kind = BtnKind.Danger, loading = busy)
                        }
                    }
                    if (d.status != "Invoiced") {
                        MizanButton("Convert to invoice", {
                            busy = true
                            scope.launch {
                                ApiClient.call { vm.api().quoteAction(number, "convert") }.fold(
                                    onSuccess = { vm.showToast("Converted to a draft invoice."); onBack() },
                                    onFailure = { vm.showToast(it.message ?: "Convert failed.", ok = false) }
                                )
                                busy = false
                            }
                        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
                        MizanButton("Edit", onEdit, Modifier.fillMaxWidth(), kind = BtnKind.Ghost)
                    }
                }
                "challan" -> {
                    if (d.status == "Draft") MizanButton("Mark dispatched", { act("Dispatch") { vm.api().challanAction(number, "dispatch"); "Challan dispatched." } }, Modifier.fillMaxWidth(), loading = busy)
                    if (d.status == "Draft" || d.status == "Dispatched") MizanButton("Mark delivered", { act("Deliver") { vm.api().challanAction(number, "deliver"); "Challan delivered." } }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
                    if (d.status != "Invoiced") {
                        MizanButton("Convert to invoice", {
                            busy = true
                            scope.launch {
                                ApiClient.call { vm.api().challanAction(number, "convert") }.fold(
                                    onSuccess = { vm.showToast("Converted to a draft invoice."); onBack() },
                                    onFailure = { vm.showToast(it.message ?: "Convert failed.", ok = false) }
                                )
                                busy = false
                            }
                        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
                        MizanButton("Edit", onEdit, Modifier.fillMaxWidth(), kind = BtnKind.Ghost)
                    }
                }
            }
            if (kind == "invoice" || kind == "bill" || cfg.isCredit) {
                MizanButton("Delete", { confirmDelete = true }, Modifier.fillMaxWidth(), kind = BtnKind.Danger)
            } else if (kind == "quote" || kind == "challan") {
                MizanButton("Delete", { confirmDelete = true }, Modifier.fillMaxWidth(), kind = BtnKind.Danger)
            }
        }
        if ((d.payments ?: emptyList()).isNotEmpty()) {
            Spacer(Modifier.height(14.dp))
            Text("Payments", fontWeight = FontWeight.Bold, color = c.ink)
            (d.payments ?: emptyList()).forEach { p ->
                Text("${p.date ?: ""} · ${money(p.amount)} · ${p.mode ?: ""}", color = c.inkSoft, fontSize = 12.5.sp)
            }
        }
    }

    MizanConfirmDialog(
        show = confirmDelete,
        title = "Are you sure?",
        body = "Delete ${d?.number ?: ""}? This cannot be brought back.",
        confirmText = "Yes, delete",
        onConfirm = {
            confirmDelete = false
            busy = true
            scope.launch {
                ApiClient.call {
                    when (kind) {
                        "invoice" -> vm.api().deleteInvoice(number)
                        "bill" -> vm.api().deleteBill(number)
                        "credit" -> vm.api().deleteCreditNote(number)
                        "vendorcredit" -> vm.api().deleteVendorCredit(number)
                        "quote" -> vm.api().deleteQuote(number)
                        else -> vm.api().deleteChallan(number)
                    }
                }.fold(
                    onSuccess = { vm.showToast("Deleted."); onBack() },
                    onFailure = { vm.showToast(it.message ?: "Delete failed.", ok = false) }
                )
                busy = false
            }
        },
        onDismiss = { confirmDelete = false }
    )
}

data class LineState(
    var itemId: Int? = null,
    var description: String = "",
    var quantity: String = "1",
    var rate: String = "",
    var discountPct: String = "0",
    var taxId: Int? = null
)

@Composable
fun DocFormScreen(vm: MizanViewModel, kind: String, number: String?, onDone: () -> Unit) {
    val cfg = DocKinds.getValue(kind)
    val c = MizanTheme.colors
    var contacts by remember { mutableStateOf<List<ContactRow>>(emptyList()) }
    var items by remember { mutableStateOf<List<ItemRow>>(emptyList()) }
    var taxes by remember { mutableStateOf<List<TaxRow>>(emptyList()) }
    var contactIdx by remember { mutableStateOf(0) }
    var date by remember { mutableStateOf(java.time.LocalDate.now().toString()) }
    var dueDate by remember { mutableStateOf(java.time.LocalDate.now().toString()) }
    var taxModeIdx by remember { mutableStateOf(0) }
    var notes by remember { mutableStateOf("") }
    var reason by remember { mutableStateOf("") }
    val lines = remember { mutableStateListOf(LineState()) }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()

    LaunchedEffect(kind) {
        ApiClient.call { vm.api().contacts() }.onSuccess { contacts = (it.data ?: emptyList()).filter { ct ->
            if (cfg.partyLabel == "Customer") ct.type == "Customer" else ct.type == "Supplier"
        } }
        ApiClient.call { vm.api().items() }.onSuccess { items = it.data ?: emptyList() }
        ApiClient.call { vm.api().taxes() }.onSuccess { taxes = it.data ?: emptyList() }
        if (number != null) {
            ApiClient.call { loadDoc(vm, kind, number) }.onSuccess { doc ->
                if (doc != null) {
                    contactIdx = contacts.indexOfFirst { it.id == doc.contactId }.coerceAtLeast(0)
                    date = doc.date ?: date
                    dueDate = doc.dueDate ?: dueDate
                    taxModeIdx = if (doc.taxMode == "inclusive") 1 else 0
                    notes = doc.notes ?: ""
                    reason = doc.reason ?: ""
                    lines.clear()
                    (doc.lines ?: emptyList()).forEach { l ->
                        lines.add(LineState(l.itemId, l.description ?: "", l.quantity.toString(), l.rate.toString(), l.discountPct.toString(), l.taxId))
                    }
                    if (lines.isEmpty()) lines.add(LineState())
                }
            }
        }
    }

    fun submit(send: Boolean) {
        val contact = contacts.getOrNull(contactIdx) ?: run { vm.showToast("Pick a ${cfg.partyLabel.lowercase()} first.", ok = false); return }
        busy = true
        scope.launch {
            val linesJson = JsonArray()
            lines.filter { it.description.isNotBlank() || it.itemId != null || (it.rate.toDoubleOrNull() ?: 0.0) > 0 }.forEach { l ->
                val o = JsonObject()
                o.addProperty("item_id", l.itemId)
                o.addProperty("description", l.description)
                o.addProperty("quantity", l.quantity.toDoubleOrNull() ?: 1.0)
                o.addProperty("rate", l.rate.toDoubleOrNull() ?: 0.0)
                o.addProperty("discount_pct", l.discountPct.toDoubleOrNull() ?: 0.0)
                o.addProperty("tax_id", l.taxId)
                linesJson.add(o)
            }
            val body = JsonObject()
            body.addProperty("contact_id", contact.id)
            body.addProperty("date", date)
            if (cfg.hasDueDate) body.addProperty("due_date", dueDate)
            body.addProperty("tax_mode", if (taxModeIdx == 1) "inclusive" else "exclusive")
            body.addProperty("notes", notes)
            if (cfg.isCredit) body.addProperty("reason", reason)
            body.addProperty("action", if (kind == "bill") (if (send) "open" else "draft") else (if (send) "send" else "draft"))
            body.add("lines", linesJson)
            val api = vm.api()
            val result = ApiClient.call {
                when {
                    kind == "invoice" && number == null -> api.createInvoice(body)
                    kind == "invoice" -> api.updateInvoice(number!!, body)
                    kind == "bill" && number == null -> api.createBill(body)
                    kind == "bill" -> api.updateBill(number!!, body)
                    kind == "credit" -> api.createCreditNote(body)
                    kind == "vendorcredit" -> api.createVendorCredit(body)
                    kind == "quote" && number == null -> api.createQuote(body)
                    kind == "quote" -> api.updateQuote(number!!, body)
                    kind == "challan" && number == null -> api.createChallan(body)
                    else -> api.updateChallan(number!!, body)
                }
            }
            busy = false
            result.fold(
                onSuccess = { vm.showToast("Saved."); onDone() },
                onFailure = { vm.showToast(it.message ?: "Save failed.", ok = false) }
            )
        }
    }

    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(if (number == null) "New ${cfg.title.dropLast(1)}" else "Edit $number", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanDropdown(cfg.partyLabel, contacts.getOrNull(contactIdx)?.name ?: "", contacts.map { it.name ?: "" }, { contactIdx = it })
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Box(Modifier.weight(1f)) { MizanDateField(date, { date = it }, "Date") }
            if (cfg.hasDueDate) {
                Box(Modifier.weight(1f)) { MizanDateField(dueDate, { dueDate = it }, "Due date") }
            }
        }
        MizanDropdown("Tax mode", if (taxModeIdx == 1) "Tax Inclusive" else "Tax Exclusive", listOf("Tax Exclusive", "Tax Inclusive"), { taxModeIdx = it })
        if (cfg.isCredit) MizanTextField(reason, { reason = it }, "Reason")
        Text("Lines", fontWeight = FontWeight.Bold, color = c.ink)
        lines.forEachIndexed { idx, line ->
            MizanCard {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Text("Line ${idx + 1}", fontWeight = FontWeight.SemiBold, color = c.ink)
                        if (lines.size > 1) {
                            IconButton(onClick = { lines.removeAt(idx) }) {
                                Icon(Icons.Filled.Delete, contentDescription = "Remove line", tint = c.magenta)
                            }
                        }
                    }
                    MizanDropdown("Item", items.firstOrNull { it.id == line.itemId }?.name ?: "Custom line", listOf("Custom line") + items.map { it.name ?: "" }, { sel ->
                        lines[idx] = if (sel == 0) {
                            line.copy(itemId = null)
                        } else {
                            val item = items[sel - 1]
                            line.copy(itemId = item.id, description = item.name ?: "", rate = item.rate.toString(), taxId = item.taxId)
                        }
                    })
                    MizanTextField(line.description, { lines[idx] = line.copy(description = it) }, "Description")
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        Box(Modifier.weight(1f)) { MizanTextField(line.quantity, { lines[idx] = line.copy(quantity = it) }, "Qty", numeric = true) }
                        Box(Modifier.weight(1f)) { MizanTextField(line.rate, { lines[idx] = line.copy(rate = it) }, "Rate", numeric = true) }
                        Box(Modifier.weight(1f)) { MizanTextField(line.discountPct, { lines[idx] = line.copy(discountPct = it) }, "Disc %", numeric = true) }
                    }
                    MizanDropdown("Tax", taxes.firstOrNull { it.id == line.taxId }?.let { "${it.name} (${it.rate}%)" } ?: "No tax",
                        listOf("No tax") + taxes.map { "${it.name} (${it.rate}%)" }, { sel ->
                            lines[idx] = line.copy(taxId = if (sel == 0) null else taxes[sel - 1].id)
                        })
                }
            }
        }
        MizanButton("Add line", { lines.add(LineState()) }, Modifier.fillMaxWidth(), kind = BtnKind.Ghost)
        MizanTextField(notes, { notes = it }, "Notes", multiline = true)
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            MizanButton("Save as draft", { submit(false) }, Modifier.weight(1f), kind = BtnKind.Ghost, loading = busy)
            if (!cfg.isCredit && kind != "challan") {
                MizanButton(if (kind == "bill") "Save and open" else "Save and send", { submit(true) }, Modifier.weight(1f), kind = BtnKind.Confirm, loading = busy)
            } else {
                MizanButton("Save", { submit(true) }, Modifier.weight(1f), kind = BtnKind.Confirm, loading = busy)
            }
        }
    }
}
