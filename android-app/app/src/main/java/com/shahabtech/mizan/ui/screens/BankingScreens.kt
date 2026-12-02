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
import androidx.compose.material.icons.filled.AccountBalance
import androidx.compose.material.icons.filled.ReceiptLong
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
import com.shahabtech.mizan.data.BankAccountRow
import com.shahabtech.mizan.data.BankTxnRow
import com.shahabtech.mizan.data.MizanViewModel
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
fun BankingScreen(vm: MizanViewModel, onOpenAccount: (Int) -> Unit, onNewAccount: () -> Unit) {
    val c = MizanTheme.colors
    var rows by remember { mutableStateOf<List<BankAccountRow>?>(null) }
    LaunchedEffect(Unit) {
        ApiClient.call { vm.api().bankAccounts() }.fold(onSuccess = { rows = it.data ?: emptyList() }, onFailure = { rows = emptyList() })
    }
    Scaffold(containerColor = c.background, floatingActionButton = {
        FloatingActionButton(onClick = onNewAccount, containerColor = c.green, contentColor = c.ink) { Icon(Icons.Filled.Add, null) }
    }) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            val list = rows
            if (list == null) LoadingBox() else if (list.isEmpty()) MizanEmptyState(Icons.Filled.AccountBalance, "No bank accounts yet", "Add your first bank account with the + button.")
            else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(list) { a ->
                    MizanCard(Modifier.clickable { a.id?.let(onOpenAccount) }) {
                        Column {
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text(a.bankName ?: "", fontWeight = FontWeight.Bold, color = c.ink)
                                if (a.pending > 0) StatusChip("${a.pending} to review")
                            }
                            Text("${a.type ?: ""} ···· ${a.last4 ?: ""}", color = c.inkSoft, fontSize = 12.sp)
                            Text(money(a.balance), fontSize = 17.sp, fontWeight = FontWeight.Bold, color = c.ink)
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun BankAccountFormScreen(vm: MizanViewModel, onDone: () -> Unit) {
    val c = MizanTheme.colors
    var name by remember { mutableStateOf("") }
    var typeIdx by remember { mutableStateOf(0) }
    var last4 by remember { mutableStateOf("") }
    var opening by remember { mutableStateOf("0") }
    var busy by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()
    val types = listOf("Bank", "Credit Card", "Cash")
    Column(Modifier.fillMaxSize().padding(16.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text("New account", fontSize = 19.sp, fontWeight = FontWeight.Bold, color = c.ink)
        MizanTextField(name, { name = it }, "Bank name")
        MizanDropdown("Type", types[typeIdx], types, { typeIdx = it })
        MizanTextField(last4, { last4 = it }, "Last 4 digits")
        MizanTextField(opening, { opening = it }, "Opening balance", numeric = true)
        MizanButton("Save account", {
            busy = true
            scope.launch {
                ApiClient.call { vm.api().createBankAccount(jsonOf("bank_name" to name, "type" to types[typeIdx], "account_last4" to last4, "opening_balance" to (opening.toDoubleOrNull() ?: 0.0))) }.fold(
                    onSuccess = { vm.showToast("Account added."); onDone() },
                    onFailure = { vm.showToast(it.message ?: "Save failed.", ok = false) })
                busy = false
            }
        }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm, loading = busy)
    }
}

@Composable
fun BankTxnsScreen(vm: MizanViewModel, accountId: Int) {
    val c = MizanTheme.colors
    var account by remember { mutableStateOf<BankAccountRow?>(null) }
    var txns by remember { mutableStateOf<List<BankTxnRow>?>(null) }
    var desc by remember { mutableStateOf("") }
    var amount by remember { mutableStateOf("") }
    var date by remember { mutableStateOf(java.time.LocalDate.now().toString()) }
    var category by remember { mutableStateOf("") }
    var deleteId by remember { mutableStateOf<Int?>(null) }
    val scope = rememberCoroutineScope()
    val categories = listOf("Sales", "Customer Payment", "Supplier Payment", "Purchases", "Rent", "Utilities", "Salaries and Wages", "Bank Charges", "Other Income", "General Expenses")

    suspend fun reload() {
        ApiClient.call { vm.api().bankTxns(accountId) }.fold(
            onSuccess = { account = it.account; txns = it.data ?: emptyList() },
            onFailure = { vm.showToast(it.message ?: "Failed to load.", ok = false) })
    }
    LaunchedEffect(accountId) { reload() }

    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Text(account?.bankName ?: "Account", fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Text("Balance ${money(account?.balance ?: 0.0)}", color = c.inkSoft, fontSize = 13.sp)
        Spacer(Modifier.height(10.dp))
        MizanCard {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("Add a line (money in positive, money out negative)", fontWeight = FontWeight.SemiBold, color = c.ink, fontSize = 13.sp)
                MizanTextField(desc, { desc = it }, "Description")
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    Column(Modifier.weight(1f)) { MizanTextField(amount, { amount = it }, "Amount", numeric = true) }
                    Column(Modifier.weight(1f)) { MizanDateField(date, { date = it }, "Date") }
                }
                MizanButton("Add line", {
                    scope.launch {
                        ApiClient.call { vm.api().createBankTxn(accountId, jsonOf("date" to date, "description" to desc, "amount" to (amount.toDoubleOrNull() ?: 0.0))) }.fold(
                            onSuccess = { vm.showToast("Line added."); desc = ""; amount = ""; reload() },
                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                    }
                }, Modifier.fillMaxWidth(), kind = BtnKind.Confirm)
            }
        }
        Spacer(Modifier.height(12.dp))
        val list = txns
        if (list == null) LoadingBox() else if (list.isEmpty()) MizanEmptyState(Icons.Filled.ReceiptLong, "No lines yet", "Lines you add or import will appear here.")
        else LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
            items(list) { t ->
                MizanCard {
                    Column(verticalArrangement = Arrangement.spacedBy(5.dp)) {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text(t.description ?: "", fontWeight = FontWeight.Medium, color = c.ink, modifier = Modifier.weight(1f))
                            Text(money(t.amount), fontWeight = FontWeight.SemiBold, color = if (t.amount < 0) c.magentaDark else c.greenDark)
                        }
                        Text("${t.date ?: ""} · ${t.category ?: "Uncategorized"} · ${t.source ?: ""}${t.matchedRef?.let { " · matched $it" } ?: ""}", color = c.inkSoft, fontSize = 11.5.sp)
                        if (t.counted != true) {
                            MizanDropdown("Categorize as", category.ifBlank { categories[0] }, categories, { category = categories[it] })
                            // Card actions: outlined buttons, right aligned, main action closest to the thumb.
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp, Alignment.End)) {
                                MizanOutlineButton("Delete", { deleteId = t.id }, kind = BtnKind.Danger)
                                MizanOutlineButton("Categorize", {
                                    scope.launch {
                                        ApiClient.call { vm.api().categorize(t.id ?: 0, jsonOf("category" to category.ifBlank { categories[0] })) }.fold(
                                            onSuccess = { vm.showToast("Categorized and counted."); reload() },
                                            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                                    }
                                }, kind = BtnKind.Confirm)
                            }
                        } else {
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp, Alignment.End)) {
                                if (t.paymentId == null) MizanOutlineButton("Delete", { deleteId = t.id }, kind = BtnKind.Danger)
                                MizanOutlineButton("Uncategorize", {
                                    scope.launch { ApiClient.call { vm.api().uncategorize(t.id ?: 0) }.fold(onSuccess = { vm.showToast("Moved back to review."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
                                })
                            }
                        }
                    }
                }
            }
        }
    }
    MizanConfirmDialog(deleteId != null, "Are you sure?", "Delete this bank line?", "Yes, delete",
        onConfirm = {
            val id = deleteId; deleteId = null
            if (id != null) scope.launch { ApiClient.call { vm.api().deleteBankTxn(id) }.fold(onSuccess = { vm.showToast("Deleted."); reload() }, onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) }) }
        }, onDismiss = { deleteId = null })
}
