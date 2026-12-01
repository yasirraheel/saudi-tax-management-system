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
import com.shahabtech.mizan.data.ContactRow
import com.shahabtech.mizan.data.ExpenseRow
import com.shahabtech.mizan.data.ItemRow
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.PaymentRow
import com.shahabtech.mizan.data.TaxRow
import com.shahabtech.mizan.data.jsonOf
import com.shahabtech.mizan.data.money
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.EmptyText
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanCard
import com.shahabtech.mizan.ui.components.MizanConfirmDialog
import com.shahabtech.mizan.ui.components.MizanDropdown
import com.shahabtech.mizan.ui.components.MizanTextField
import com.shahabtech.mizan.ui.components.StatusChip
import kotlinx.coroutines.launch

@Composable
fun ItemsScreen(vm: MizanViewModel, onNew: () -> Unit, onEdit: (Int) -> Unit) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<ItemRow>?>(null) }
    var deleteId by remember { mutableStateOf<Int?>(null) }
    val scope = rememberCoroutineScope()
    suspend fun reload() { ApiClient.call { vm.api().items() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() }) }
    LaunchedEffect(Unit) { reload() }
    Scaffold(containerColor = c.background, floatingActionButton = {
        FloatingActionButton(onClick = onNew, containerColor = c.green, contentColor = c.ink) { Icon(Icons.Filled.Add, null) }
    }) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            Text("Items", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
            Spacer(Modifier.height(10.dp))
            val list = rows
            if (list == null) LoadingBox() else if (list.isEmpty()) EmptyText("No items yet.")
            else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(list) { item ->
                    MizanCard(Modifier.clickable { item.id?.let(onEdit) }) {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Column(Modifier.weight(1f)) {
                                Text(item.name ?: "", fontWeight = FontWeight.Bold, color = c.ink)
                                Text("${item.sku ?: ""} · ${item.taxName ?: "No tax"}", color = c.inkSoft, fontSize = 12.sp)
                            }
                            Text(money(item.rate), fontWeight = FontWeight.SemiBold, color = c.ink)
                        }
                    }
                }
            }
        }
    }
    MizanConfirmDialog(deleteId != null, "Are you sure?", "Delete this item?", "Yes, delete",
        onConfirm = {
            val id = deleteId; deleteId = null
            if (id != null) scope.launch { ApiClient.call { vm.api().deleteItem(id) }.fold(onSuccess = { vm.showToast("Deleted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
        }, onDismiss = { deleteId = null })
}

@Composable
fun ItemFormScreen(vm: MizanViewModel, id: Int?, onDone: () -> Unit) {
    val c = MizanTheme.colors
    var name by remember { mutableStateOf("") }
    var sku by remember { mutableStateOf("") }
    var rate by remember { mutableStateOf("") }
    var unit by remember { mutableStateOf("pcs") }
    var taxes by remember { mutableStateOf<List<TaxRow>>(emptyList()) }
    var taxIdx by remember { mutableStateOf(0) }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    LaunchedEffect(id) {
        ApiClient.call { vm.api().taxes() }.onSuccess { taxes = it.data ?: emptyList() }
        if (id != null) {
            ApiClient.call { vm.api().items() }.onSuccess { resp ->
                resp.data?.firstOrNull { it.id == id }?.let { item ->
                    name = item.name ?: ""; sku = item.sku ?: ""; rate = item.rate.toString(); unit = item.unit ?: "pcs"
                    taxIdx = taxes.indexOfFirst { t -> t.id == item.taxId } + 1
                }
            }
        }
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(if (id == null) "New item" else "Edit item", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(name, { name = it }, "Name")
        MizanTextField(sku, { sku = it }, "SKU")
        MizanTextField(rate, { rate = it }, "Rate", numeric = true)
        MizanTextField(unit, { unit = it }, "Unit")
        MizanDropdown("Tax", if (taxIdx == 0) "No tax" else taxes.getOrNull(taxIdx - 1)?.name ?: "", listOf("No tax") + taxes.map { "${it.name} (${it.rate}%)" }, { taxIdx = it })
        MizanButton("Save", {
            busy = true
            scope.launch {
                val body = jsonOf("name" to name, "sku" to sku, "rate" to (rate.toDoubleOrNull() ?: 0.0), "unit" to unit, "tax_id" to if (taxIdx == 0) null else taxes.getOrNull(taxIdx - 1)?.id)
                ApiClient.call { if (id == null) vm.api().createItem(body) else vm.api().updateItem(id, body) }.fold(
                    onSuccess = { vm.showToast("Saved."); onDone() },
                    onFailure = { vm.showToast(it.message ?: "Save failed.", ok = false) })
                busy = false
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
    }
}

@Composable
fun ContactsScreen(vm: MizanViewModel, onNew: () -> Unit, onEdit: (Int) -> Unit) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<ContactRow>?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().contacts() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    Scaffold(containerColor = c.background, floatingActionButton = {
        FloatingActionButton(onClick = onNew, containerColor = c.green, contentColor = c.ink) { Icon(Icons.Filled.Add, null) }
    }) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            Text("Contacts", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
            Spacer(Modifier.height(10.dp))
            val list = rows
            if (list == null) LoadingBox() else if (list.isEmpty()) EmptyText("No contacts yet.")
            else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(list) { ct ->
                    MizanCard(Modifier.clickable { ct.id?.let(onEdit) }) {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Column(Modifier.weight(1f)) {
                                Text(ct.name ?: "", fontWeight = FontWeight.Bold, color = c.ink)
                                Text("${ct.email ?: ""} · ${ct.city ?: ""}", color = c.inkSoft, fontSize = 12.sp)
                            }
                            StatusChip(ct.type ?: "")
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun ContactFormScreen(vm: MizanViewModel, id: Int?, onDone: () -> Unit) {
    val c = MizanTheme.colors
    var name by remember { mutableStateOf("") }
    var typeIdx by remember { mutableStateOf(0) }
    var email by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var vat by remember { mutableStateOf("") }
    var city by remember { mutableStateOf("") }
    var street by remember { mutableStateOf("") }
    var building by remember { mutableStateOf("") }
    var district by remember { mutableStateOf("") }
    var postal by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    LaunchedEffect(id) {
        if (id != null) {
            ApiClient.call { vm.api().contacts() }.onSuccess { resp ->
                resp.data?.firstOrNull { it.id == id }?.let { ct ->
                    name = ct.name ?: ""; typeIdx = if (ct.type == "Supplier") 1 else 0; email = ct.email ?: ""
                    phone = ct.phone ?: ""; vat = ct.vatNumber ?: ""; city = ct.city ?: ""; street = ct.street ?: ""
                    building = ct.buildingNumber ?: ""; district = ct.district ?: ""; postal = ct.postalCode ?: ""
                }
            }
        }
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(if (id == null) "New contact" else "Edit contact", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(name, { name = it }, "Name")
        MizanDropdown("Type", if (typeIdx == 1) "Supplier" else "Customer", listOf("Customer", "Supplier"), { typeIdx = it })
        MizanTextField(email, { email = it }, "Email")
        MizanTextField(phone, { phone = it }, "Phone")
        MizanTextField(vat, { vat = it }, "VAT number")
        MizanTextField(city, { city = it }, "City")
        MizanTextField(street, { street = it }, "Street")
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Column(Modifier.weight(1f)) { MizanTextField(building, { building = it }, "Building no.") }
            Column(Modifier.weight(1f)) { MizanTextField(postal, { postal = it }, "Postal code") }
        }
        MizanTextField(district, { district = it }, "District")
        Text("City and address are needed for Fatoora standard invoices.", color = c.inkSoft, fontSize = 11.5.sp)
        MizanButton("Save", {
            busy = true
            scope.launch {
                val body = jsonOf("name" to name, "type" to if (typeIdx == 1) "Supplier" else "Customer", "email" to email, "phone" to phone,
                    "vat_number" to vat, "city" to city, "street" to street, "building_number" to building, "district" to district, "postal_code" to postal)
                ApiClient.call { if (id == null) vm.api().createContact(body) else vm.api().updateContact(id, body) }.fold(
                    onSuccess = { vm.showToast("Saved."); onDone() },
                    onFailure = { vm.showToast(it.message ?: "Save failed.", ok = false) })
                busy = false
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
    }
}

@Composable
fun TaxesScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<TaxRow>?>(null) }
    var name by remember { mutableStateOf("") }
    var rate by remember { mutableStateOf("") }
    var deleteId by remember { mutableStateOf<Int?>(null) }
    val scope = rememberCoroutineScope()
    suspend fun reload() { ApiClient.call { vm.api().taxes() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() }) }
    LaunchedEffect(Unit) { reload() }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Text("Taxes", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(10.dp))
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                MizanTextField(name, { name = it }, "Tax name (e.g. VAT 15%)")
                MizanTextField(rate, { rate = it }, "Rate %", numeric = true)
                MizanButton("Add tax", {
                    scope.launch {
                        ApiClient.call { vm.api().createTax(jsonOf("name" to name, "rate" to (rate.toDoubleOrNull() ?: 0.0))) }.fold(
                            onSuccess = { vm.showToast("Tax added."); name = ""; rate = ""; reload() },
                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                    }
                }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm)
            }
        }
        Spacer(Modifier.height(12.dp))
        val list = rows
        if (list == null) LoadingBox() else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
            items(list) { tax ->
                MizanCard(Modifier.clickable { deleteId = tax.id }) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text(tax.name ?: "", color = c.ink, fontWeight = FontWeight.Medium)
                        Text("${tax.rate}%", color = c.ink, fontWeight = FontWeight.SemiBold)
                    }
                }
            }
        }
        Text("Tap a tax to delete it.", color = c.inkSoft, fontSize = 11.5.sp)
    }
    MizanConfirmDialog(deleteId != null, "Are you sure?", "Delete this tax?", "Yes, delete",
        onConfirm = {
            val id = deleteId; deleteId = null
            if (id != null) scope.launch { ApiClient.call { vm.api().deleteTax(id) }.fold(onSuccess = { vm.showToast("Deleted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
        }, onDismiss = { deleteId = null })
}

@Composable
fun ExpensesScreen(vm: MizanViewModel, onNew: () -> Unit) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<ExpenseRow>?>(null) }
    var deleteNumber by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()
    suspend fun reload() { ApiClient.call { vm.api().expenses() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() }) }
    LaunchedEffect(Unit) { reload() }
    Scaffold(containerColor = c.background, floatingActionButton = {
        FloatingActionButton(onClick = onNew, containerColor = c.green, contentColor = c.ink) { Icon(Icons.Filled.Add, null) }
    }) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            Text("Expenses", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
            Spacer(Modifier.height(10.dp))
            val list = rows
            if (list == null) LoadingBox() else if (list.isEmpty()) EmptyText("No expenses yet.")
            else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(list) { e ->
                    MizanCard {
                        Column {
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("${e.number} · ${e.paidTo ?: ""}", fontWeight = FontWeight.Bold, color = c.ink)
                                Text(money(e.gross), fontWeight = FontWeight.SemiBold, color = c.ink)
                            }
                            Text("${e.category} · ${e.date} · VAT ${money(e.vat)}", color = c.inkSoft, fontSize = 12.sp)
                            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                if (e.checked != true) {
                                    MizanButton("Mark checked", {
                                        scope.launch { ApiClient.call { vm.api().checkExpense(e.number ?: "") }.fold(onSuccess = { vm.showToast("Checked and posted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                                    }, kind = BtnKind.Confirm)
                                }
                                MizanButton("Delete", { deleteNumber = e.number }, kind = BtnKind.Danger)
                            }
                        }
                    }
                }
            }
        }
    }
    MizanConfirmDialog(deleteNumber != null, "Are you sure?", "Delete expense ${deleteNumber ?: ""}?", "Yes, delete",
        onConfirm = {
            val n = deleteNumber; deleteNumber = null
            if (n != null) scope.launch { ApiClient.call { vm.api().deleteExpense(n) }.fold(onSuccess = { vm.showToast("Deleted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
        }, onDismiss = { deleteNumber = null })
}

@Composable
fun ExpenseFormScreen(vm: MizanViewModel, onDone: () -> Unit) {
    val c = MizanTheme.colors
    var paidTo by remember { mutableStateOf("") }
    var date by remember { mutableStateOf(java.time.LocalDate.now().toString()) }
    var category by remember { mutableStateOf("General Expenses") }
    var gross by remember { mutableStateOf("") }
    var taxes by remember { mutableStateOf<List<TaxRow>>(emptyList()) }
    var taxIdx by remember { mutableStateOf(0) }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    val categories = listOf("Office Supplies", "Rent", "Utilities", "Salaries and Wages", "Bank Charges", "Advertising", "Purchases", "General Expenses")
    LaunchedEffect(Unit) { ApiClient.call { vm.api().taxes() }.onSuccess { taxes = it.data ?: emptyList() } }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text("New expense", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(paidTo, { paidTo = it }, "Paid to")
        MizanTextField(date, { date = it }, "Date (YYYY-MM-DD)")
        MizanDropdown("Category", category, categories, { category = categories[it] })
        MizanTextField(gross, { gross = it }, "Amount (incl. VAT)", numeric = true)
        MizanDropdown("Tax", if (taxIdx == 0) "No tax" else taxes.getOrNull(taxIdx - 1)?.name ?: "", listOf("No tax") + taxes.map { "${it.name} (${it.rate}%)" }, { taxIdx = it })
        MizanButton("Save expense", {
            busy = true
            scope.launch {
                val body = jsonOf("paid_to" to paidTo, "date" to date, "category" to category, "gross" to (gross.toDoubleOrNull() ?: 0.0), "tax_id" to if (taxIdx == 0) null else taxes.getOrNull(taxIdx - 1)?.id)
                ApiClient.call { vm.api().createExpense(body) }.fold(
                    onSuccess = { vm.showToast("Expense saved."); onDone() },
                    onFailure = { vm.showToast(it.message ?: "Save failed.", ok = false) })
                busy = false
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
    }
}

@Composable
fun PaymentsScreen(vm: MizanViewModel, type: String) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<PaymentRow>?>(null) }
    var deleteId by remember { mutableStateOf<Int?>(null) }
    val scope = rememberCoroutineScope()
    suspend fun reload() { ApiClient.call { vm.api().payments(type) }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() }) }
    LaunchedEffect(type) { reload() }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Text(if (type == "received") "Payments Received" else "Payments Made", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Text("Record a payment from an invoice or bill detail page.", color = c.inkSoft, fontSize = 12.sp)
        Spacer(Modifier.height(10.dp))
        val list = rows
        if (list == null) LoadingBox() else if (list.isEmpty()) EmptyText("No payments yet.")
        else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
            items(list) { p ->
                MizanCard(Modifier.clickable { deleteId = p.id }) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Column(Modifier.weight(1f)) {
                            Text("${p.document ?: ""} · ${p.contact ?: ""}", fontWeight = FontWeight.Bold, color = c.ink)
                            Text("${p.date ?: ""} · ${p.mode ?: ""} · ${p.bankAccount ?: "No bank account"}", color = c.inkSoft, fontSize = 12.sp)
                        }
                        Text(money(p.amount), fontWeight = FontWeight.SemiBold, color = c.ink)
                    }
                }
            }
        }
        Text("Tap a payment to delete it.", color = c.inkSoft, fontSize = 11.5.sp)
    }
    MizanConfirmDialog(deleteId != null, "Are you sure?", "Delete this payment? Balances will be corrected.", "Yes, delete",
        onConfirm = {
            val id = deleteId; deleteId = null
            if (id != null) scope.launch { ApiClient.call { vm.api().deletePayment(id) }.fold(onSuccess = { vm.showToast("Deleted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
        }, onDismiss = { deleteId = null })
}
