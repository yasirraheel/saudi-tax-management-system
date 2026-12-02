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
import androidx.compose.material.icons.filled.Contacts
import androidx.compose.material.icons.filled.Inventory
import androidx.compose.material.icons.filled.MonetizationOn
import androidx.compose.material.icons.filled.Wallet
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
            val list = rows
            if (list == null) LoadingBox() else if (list.isEmpty()) MizanEmptyState(Icons.Filled.Inventory, "No items yet", "Add your first product or service with the + button.")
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
    var cost by remember { mutableStateOf("") }
    var unit by remember { mutableStateOf("pcs") }
    var description by remember { mutableStateOf("") }
    var purchaseDescription by remember { mutableStateOf("") }
    var typeIdx by remember { mutableStateOf(1) }
    var salesIdx by remember { mutableStateOf(0) }
    var purchaseIdx by remember { mutableStateOf(0) }
    var digitalIdx by remember { mutableStateOf(1) }
    var taxes by remember { mutableStateOf<List<TaxRow>>(emptyList()) }
    var taxIdx by remember { mutableStateOf(0) }
    var vendors by remember { mutableStateOf<List<ContactRow>>(emptyList()) }
    var vendorIdx by remember { mutableStateOf(0) }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    LaunchedEffect(id) {
        ApiClient.call { vm.api().taxes() }.onSuccess { taxes = it.data ?: emptyList() }
        ApiClient.call { vm.api().contacts() }.onSuccess { resp ->
            vendors = (resp.data ?: emptyList()).filter { it.type == "Supplier" || it.type == "Both" }
        }
        if (id != null) {
            ApiClient.call { vm.api().items() }.onSuccess { resp ->
                resp.data?.firstOrNull { it.id == id }?.let { item ->
                    name = item.name ?: ""; sku = item.sku ?: ""; rate = item.rate.toString(); unit = item.unit ?: "pcs"
                    cost = if (item.costPrice != 0.0) item.costPrice.toString() else ""
                    description = item.description ?: ""; purchaseDescription = item.purchaseDescription ?: ""
                    typeIdx = if (item.type == "Goods") 0 else 1
                    salesIdx = if (item.salesInfo == false) 1 else 0
                    purchaseIdx = if (item.purchaseInfo == false) 1 else 0
                    digitalIdx = if (item.isDigitalService == true) 0 else 1
                    taxIdx = taxes.indexOfFirst { t -> t.id == item.taxId } + 1
                    vendorIdx = vendors.indexOfFirst { v -> v.id == item.preferredVendorId } + 1
                }
            }
        }
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(if (id == null) "New item" else "Edit item", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(name, { name = it }, "Name")
        MizanTextField(sku, { sku = it }, "SKU")
        MizanDropdown("Type", if (typeIdx == 0) "Goods" else "Service", listOf("Goods", "Service"), { typeIdx = it })
        MizanTextField(unit, { unit = it }, "Unit")
        if (typeIdx == 1) MizanDropdown("Digital service", if (digitalIdx == 0) "Yes" else "No", listOf("Yes", "No"), { digitalIdx = it })
        Text("Sales information", fontWeight = FontWeight.Bold, color = c.ink)
        MizanDropdown("Sell this item", if (salesIdx == 0) "Yes" else "No", listOf("Yes", "No"), { salesIdx = it })
        if (salesIdx == 0) {
            MizanTextField(rate, { rate = it }, "Selling price", numeric = true)
            MizanTextField(description, { description = it }, "Sales description")
        }
        MizanDropdown("Tax", if (taxIdx == 0) "No tax" else taxes.getOrNull(taxIdx - 1)?.name ?: "", listOf("No tax") + taxes.map { "${it.name} (${it.rate}%)" }, { taxIdx = it })
        Text("Purchase information", fontWeight = FontWeight.Bold, color = c.ink)
        MizanDropdown("Buy this item", if (purchaseIdx == 0) "Yes" else "No", listOf("Yes", "No"), { purchaseIdx = it })
        if (purchaseIdx == 0) {
            MizanTextField(cost, { cost = it }, "Cost price", numeric = true)
            MizanTextField(purchaseDescription, { purchaseDescription = it }, "Purchase description")
            MizanDropdown("Preferred vendor", if (vendorIdx == 0) "None" else vendors.getOrNull(vendorIdx - 1)?.displayName ?: vendors.getOrNull(vendorIdx - 1)?.name ?: "", listOf("None") + vendors.map { it.displayName ?: it.name ?: "" }, { vendorIdx = it })
        }
        MizanButton("Save", {
            busy = true
            scope.launch {
                val body = jsonOf("name" to name, "sku" to sku, "type" to if (typeIdx == 0) "Goods" else "Service",
                    "rate" to (rate.toDoubleOrNull() ?: 0.0), "cost_price" to (cost.toDoubleOrNull() ?: 0.0), "unit" to unit,
                    "description" to description, "purchase_description" to purchaseDescription,
                    "sales_info" to (salesIdx == 0), "purchase_info" to (purchaseIdx == 0),
                    "is_digital_service" to (typeIdx == 1 && digitalIdx == 0),
                    "preferred_vendor_id" to if (vendorIdx == 0) null else vendors.getOrNull(vendorIdx - 1)?.id,
                    "tax_id" to if (taxIdx == 0) null else taxes.getOrNull(taxIdx - 1)?.id)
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
    var filterIdx by remember { mutableStateOf(0) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().contacts() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    Scaffold(containerColor = c.background, floatingActionButton = {
        FloatingActionButton(onClick = onNew, containerColor = c.green, contentColor = c.ink) { Icon(Icons.Filled.Add, null) }
    }) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            val all = rows
            if (all == null) LoadingBox()
            else {
                MizanDropdown("Show", listOf("All contacts", "Customers", "Vendors")[filterIdx], listOf("All contacts", "Customers", "Vendors"), { filterIdx = it })
                val list = when (filterIdx) {
                    1 -> all.filter { it.type == "Customer" || it.type == "Both" }
                    2 -> all.filter { it.type == "Supplier" || it.type == "Both" }
                    else -> all
                }
                if (list.isEmpty()) MizanEmptyState(Icons.Filled.Contacts, "No contacts yet", "Add your first customer or supplier with the + button.")
                else LazyColumn(Modifier.padding(top = 10.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    items(list) { ct ->
                        MizanCard(Modifier.clickable { ct.id?.let(onEdit) }) {
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                Column(Modifier.weight(1f)) {
                                    Text(ct.displayName ?: ct.name ?: "", fontWeight = FontWeight.Bold, color = c.ink)
                                    Text("${ct.email ?: ""} · ${ct.city ?: ""}", color = c.inkSoft, fontSize = 12.sp)
                                    if (ct.outstanding > 0) Text("Outstanding SAR ${"%,.2f".format(ct.outstanding)}", color = c.inkSoft, fontSize = 12.sp)
                                    if (ct.unusedCredits > 0) Text("Unused credit SAR ${"%,.2f".format(ct.unusedCredits)}", color = c.inkSoft, fontSize = 12.sp)
                                }
                                StatusChip(ct.type ?: "")
                            }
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
    val taxTreatments = listOf("VAT Registered", "Non VAT Registered")
    val gcc = listOf("Saudi Arabia", "United Arab Emirates", "Kuwait", "Qatar", "Bahrain", "Oman")
    val buyerIdTypes = listOf("NAT", "TIN", "IQA", "PAS", "CRN", "MOM", "MLS", "SAG", "GCC", "OTH", "700")
    val paymentTerms = listOf("Due on Receipt", "Due end of month", "Due end of next month", "Net 15", "Net 30", "Net 45", "Net 60")
    var name by remember { mutableStateOf("") }
    var displayName by remember { mutableStateOf("") }
    var typeIdx by remember { mutableStateOf(0) }
    var email by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var mobile by remember { mutableStateOf("") }
    var website by remember { mutableStateOf("") }
    var vat by remember { mutableStateOf("") }
    var taxTreatmentIdx by remember { mutableStateOf(0) }
    var supplyIdx by remember { mutableStateOf(0) }
    var buyerTypeIdx by remember { mutableStateOf(1) }
    var buyerValue by remember { mutableStateOf("") }
    var opening by remember { mutableStateOf("") }
    var termsIdx by remember { mutableStateOf(0) }
    var portalIdx by remember { mutableStateOf(1) }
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
                    name = ct.name ?: ""; displayName = ct.displayName ?: ""; typeIdx = if (ct.type == "Supplier") 1 else 0; email = ct.email ?: ""
                    phone = ct.phone ?: ""; mobile = ct.mobile ?: ""; website = ct.website ?: ""; vat = ct.vatNumber ?: ""
                    taxTreatmentIdx = taxTreatments.indexOf(ct.taxTreatment).coerceAtLeast(0)
                    supplyIdx = gcc.indexOf(ct.supplyPlace).coerceAtLeast(0)
                    buyerTypeIdx = buyerIdTypes.indexOf(ct.buyerIdType).takeIf { it >= 0 } ?: 1
                    buyerValue = ct.buyerIdValue ?: ""
                    opening = if (ct.openingBalance != 0.0) ct.openingBalance.toString() else ""
                    termsIdx = paymentTerms.indexOf(ct.paymentTerms).coerceAtLeast(0)
                    portalIdx = if (ct.portalEnabled == true) 0 else 1
                    city = ct.city ?: ""; street = ct.street ?: ""
                    building = ct.buildingNumber ?: ""; district = ct.district ?: ""; postal = ct.postalCode ?: ""
                }
            }
        }
    }
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(if (id == null) "New contact" else "Edit contact", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(name, { name = it }, "Company or contact name")
        MizanTextField(displayName, { displayName = it }, "Display name (as shown on documents)")
        MizanDropdown("Type", if (typeIdx == 1) "Supplier" else "Customer", listOf("Customer", "Supplier"), { typeIdx = it })
        MizanTextField(email, { email = it }, "Email")
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Column(Modifier.weight(1f)) { MizanTextField(phone, { phone = it }, "Work phone") }
            Column(Modifier.weight(1f)) { MizanTextField(mobile, { mobile = it }, "Mobile") }
        }
        MizanTextField(website, { website = it }, "Website")
        MizanDropdown("Tax treatment", taxTreatments[taxTreatmentIdx], taxTreatments, { taxTreatmentIdx = it })
        MizanDropdown(if (typeIdx == 1) "Source of supply" else "Place of supply", gcc[supplyIdx], gcc, { supplyIdx = it })
        if (typeIdx == 0) {
            MizanTextField(vat, { vat = it }, "VAT number")
            MizanDropdown("Buyer ID type", buyerIdTypes[buyerTypeIdx], buyerIdTypes, { buyerTypeIdx = it })
            MizanTextField(buyerValue, { buyerValue = it }, "Buyer ID value")
        }
        MizanTextField(opening, { opening = it }, "Opening balance (SAR)", numeric = true)
        MizanDropdown("Payment terms", paymentTerms[termsIdx], paymentTerms, { termsIdx = it })
        MizanDropdown("Customer portal", if (portalIdx == 0) "Enabled" else "Disabled", listOf("Enabled", "Disabled"), { portalIdx = it })
        MizanTextField(city, { city = it }, "City")
        MizanTextField(street, { street = it }, "Street")
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Column(Modifier.weight(1f)) { MizanTextField(building, { building = it }, "Building no.") }
            Column(Modifier.weight(1f)) { MizanTextField(postal, { postal = it }, "Postal code") }
        }
        MizanTextField(district, { district = it }, "District")
        Text("Tax treatment, place of supply and a full address are needed before an invoice or bill can be saved for this contact.", color = c.inkSoft, fontSize = 11.5.sp)
        MizanButton("Save", {
            busy = true
            scope.launch {
                val body = jsonOf("name" to name, "display_name" to displayName, "type" to if (typeIdx == 1) "Supplier" else "Customer", "email" to email, "phone" to phone,
                    "mobile" to mobile, "website" to website,
                    "vat_number" to vat, "tax_treatment" to taxTreatments[taxTreatmentIdx], "supply_place" to gcc[supplyIdx],
                    "buyer_id_type" to if (typeIdx == 0) buyerIdTypes[buyerTypeIdx] else null, "buyer_id_value" to if (typeIdx == 0) buyerValue else null,
                    "opening_balance" to (opening.toDoubleOrNull() ?: 0.0), "payment_terms" to paymentTerms[termsIdx], "portal_enabled" to (portalIdx == 0),
                    "city" to city, "street" to street, "building_number" to building, "district" to district, "postal_code" to postal)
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
            val list = rows
            if (list == null) LoadingBox() else if (list.isEmpty()) MizanEmptyState(Icons.Filled.MonetizationOn, "No expenses yet", "Add your first expense with the + button.")
            else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(list) { e ->
                    MizanCard {
                        Column {
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("${e.number} · ${e.paidTo ?: ""}", fontWeight = FontWeight.Bold, color = c.ink)
                                Text(money(e.gross), fontWeight = FontWeight.SemiBold, color = c.ink)
                            }
                            Text("${e.category} · ${e.date} · VAT ${money(e.vat)}", color = c.inkSoft, fontSize = 12.sp)
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp, Alignment.End)) {
                                MizanOutlineButton("Delete", { deleteNumber = e.number }, kind = BtnKind.Danger)
                                if (e.checked != true) {
                                    MizanOutlineButton("Mark checked", {
                                        scope.launch { ApiClient.call { vm.api().checkExpense(e.number ?: "") }.fold(onSuccess = { vm.showToast("Checked and posted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                                    }, kind = BtnKind.Confirm)
                                }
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
        MizanDateField(date, { date = it }, "Date")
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
        val list = rows
        if (list == null) LoadingBox() else if (list.isEmpty()) MizanEmptyState(Icons.Filled.Wallet, "No payments yet", "Record a payment from an invoice or bill detail page.")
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
    }
    MizanConfirmDialog(deleteId != null, "Are you sure?", "Delete this payment? Balances will be corrected.", "Yes, delete",
        onConfirm = {
            val id = deleteId; deleteId = null
            if (id != null) scope.launch { ApiClient.call { vm.api().deletePayment(id) }.fold(onSuccess = { vm.showToast("Deleted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
        }, onDismiss = { deleteId = null })
}
