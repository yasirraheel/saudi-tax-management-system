package com.shahabtech.mizan.nav

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AccountBalance
import androidx.compose.material.icons.filled.AccountBalanceWallet
import androidx.compose.material.icons.filled.Apps
import androidx.compose.material.icons.filled.Assessment
import androidx.compose.material.icons.filled.Book
import androidx.compose.material.icons.filled.Business
import androidx.compose.material.icons.filled.Contacts
import androidx.compose.material.icons.filled.Dashboard
import androidx.compose.material.icons.filled.Description
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Inventory
import androidx.compose.material.icons.filled.LocalShipping
import androidx.compose.material.icons.filled.MonetizationOn
import androidx.compose.material.icons.filled.MoreHoriz
import androidx.compose.material.icons.filled.People
import androidx.compose.material.icons.filled.Percent
import androidx.compose.material.icons.filled.Receipt
import androidx.compose.material.icons.filled.ReceiptLong
import androidx.compose.material.icons.filled.Repeat
import androidx.compose.material.icons.filled.Settings
import androidx.compose.material.icons.filled.ShoppingCart
import androidx.compose.material.icons.filled.TrendingDown
import androidx.compose.material.icons.filled.TrendingUp
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.filled.Wallet
import androidx.compose.material3.Icon
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.ripple
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.shahabtech.mizan.AppViewModel
import com.shahabtech.mizan.R
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.admin.AdminContentScreen
import com.shahabtech.mizan.ui.admin.AdminDashboardScreen
import com.shahabtech.mizan.ui.admin.AdminPlansScreen
import com.shahabtech.mizan.ui.admin.AdminTenantsScreen
import com.shahabtech.mizan.ui.admin.AdminUsersScreen
import com.shahabtech.mizan.ui.components.MizanToastHost
import com.shahabtech.mizan.ui.screens.AccountingScreen
import com.shahabtech.mizan.ui.screens.AppearanceScreen
import com.shahabtech.mizan.ui.screens.BankAccountFormScreen
import com.shahabtech.mizan.ui.screens.BankTxnsScreen
import com.shahabtech.mizan.ui.screens.BankingScreen
import com.shahabtech.mizan.ui.screens.CompanySettingsScreen
import com.shahabtech.mizan.ui.screens.CompanyUsersScreen
import com.shahabtech.mizan.ui.screens.ContactFormScreen
import com.shahabtech.mizan.ui.screens.ContactsScreen
import com.shahabtech.mizan.ui.screens.DashboardScreen
import com.shahabtech.mizan.ui.screens.DocDetailScreen
import com.shahabtech.mizan.ui.screens.DocFormScreen
import com.shahabtech.mizan.ui.screens.DocListScreen
import com.shahabtech.mizan.ui.screens.ExpenseFormScreen
import com.shahabtech.mizan.ui.screens.ExpensesScreen
import com.shahabtech.mizan.ui.screens.FatooraScreen
import com.shahabtech.mizan.ui.screens.ItemFormScreen
import com.shahabtech.mizan.ui.screens.ItemsScreen
import com.shahabtech.mizan.ui.screens.JournalsScreen
import com.shahabtech.mizan.ui.screens.LedgerScreen
import com.shahabtech.mizan.ui.screens.LoginScreen
import com.shahabtech.mizan.ui.screens.PaymentsScreen
import com.shahabtech.mizan.ui.screens.RecurringFormScreen
import com.shahabtech.mizan.ui.screens.RecurringScreen
import com.shahabtech.mizan.ui.screens.ReportDetailScreen
import com.shahabtech.mizan.ui.screens.ReportsScreen
import com.shahabtech.mizan.ui.screens.SubscriptionScreen
import com.shahabtech.mizan.ui.screens.TaxesScreen
import com.shahabtech.mizan.ui.screens.VatScreen

data class Tab(val route: String, val label: Int, val icon: ImageVector)

@Composable
fun MizanRoot(appVm: AppViewModel) {
    val vm: MizanViewModel = viewModel(factory = object : androidx.lifecycle.ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : androidx.lifecycle.ViewModel> create(modelClass: Class<T>): T = MizanViewModel(appVm) as T
    })
    val session by vm.session.collectAsState()
    val toast by vm.toast.collectAsState()
    val c = MizanTheme.colors

    Box(Modifier.fillMaxSize().background(c.background)) {
        if (session.token.isBlank()) {
            LoginScreen(vm) { }
        } else if (session.isAdmin) {
            AdminShell(vm)
        } else {
            UserShell(vm)
        }
        MizanToastHost(toast) { vm.clearToast() }
    }
}

@Composable
private fun BottomBar(tabs: List<Tab>, current: String?, onSelect: (String) -> Unit) {
    val c = MizanTheme.colors
    // Floating rounded bar in the app palette, gold top accent, green pill on the active tab.
    Box(Modifier.fillMaxWidth().padding(horizontal = 14.dp, vertical = 10.dp)) {
        Column(
            Modifier.fillMaxWidth().clip(RoundedCornerShape(22.dp)).background(c.surface)
                .padding(horizontal = 8.dp, vertical = 8.dp)
        ) {
            Box(Modifier.fillMaxWidth().height(3.dp).clip(RoundedCornerShape(3.dp)).background(c.gold))
            Spacer(Modifier.height(6.dp))
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                tabs.forEach { tab ->
                    val selected = current == tab.route
                    Column(
                        Modifier.weight(1f).clip(RoundedCornerShape(14.dp))
                            .background(if (selected) c.green else c.surface)
                            .clickable(
                                interactionSource = remember { MutableInteractionSource() },
                                indication = ripple(color = c.blueSoft)
                            ) { onSelect(tab.route) }
                            .padding(vertical = 7.dp),
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Icon(tab.icon, contentDescription = null, tint = if (selected) c.ink else c.inkSoft, modifier = Modifier.height(21.dp))
                        Text(stringResource(tab.label), fontSize = 10.sp, fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium, color = if (selected) c.ink else c.inkSoft)
                    }
                }
            }
        }
    }
}

@Composable
private fun UserShell(vm: MizanViewModel) {
    val nav = rememberNavController()
    val entry by nav.currentBackStackEntryAsState()
    val current = entry?.destination?.route
    val tabs = listOf(
        Tab("dashboard", R.string.dashboard, Icons.Filled.Home),
        Tab("docs/invoice", R.string.sales, Icons.Filled.TrendingUp),
        Tab("docs/bill", R.string.purchases, Icons.Filled.TrendingDown),
        Tab("banking", R.string.banking, Icons.Filled.AccountBalance),
        Tab("more", R.string.more, Icons.Filled.MoreHoriz)
    )
    val topRoutes = tabs.map { it.route } + listOf("docs/credit", "docs/vendorcredit", "docs/quote", "docs/challan")
    Scaffold(
        containerColor = MizanTheme.colors.background,
        bottomBar = {
            if (current in topRoutes || current == "more") {
                BottomBar(tabs, if (current in tabs.map { it.route }) current else "more") { route ->
                    nav.navigate(route) { popUpTo("dashboard") { inclusive = false }; launchSingleTop = true }
                }
            }
        }
    ) { pad ->
        Box(Modifier.fillMaxSize().padding(pad)) {
            NavHost(nav, startDestination = "dashboard") {
                composable("dashboard") { DashboardScreen(vm) { n -> nav.navigate("doc/invoice/$n") } }
                composable("docs/{kind}", arguments = listOf(navArgument("kind") { type = NavType.StringType })) { e ->
                    val kind = e.arguments!!.getString("kind")!!
                    DocListScreen(vm, kind, onOpen = { n -> nav.navigate("doc/$kind/$n") }, onNew = { nav.navigate("docform/$kind") })
                }
                composable("doc/{kind}/{number}", arguments = listOf(navArgument("kind") { type = NavType.StringType }, navArgument("number") { type = NavType.StringType })) { e ->
                    val kind = e.arguments!!.getString("kind")!!
                    val number = e.arguments!!.getString("number")!!
                    DocDetailScreen(vm, kind, number,
                        onEdit = { nav.navigate("docform/$kind/$number") },
                        onBack = { nav.popBackStack() },
                        onOpenDoc = { k, n -> nav.navigate("doc/$k/$n") })
                }
                composable("docform/{kind}", arguments = listOf(navArgument("kind") { type = NavType.StringType })) { e ->
                    DocFormScreen(vm, e.arguments!!.getString("kind")!!, null) { nav.popBackStack() }
                }
                composable("docform/{kind}/{number}", arguments = listOf(navArgument("kind") { type = NavType.StringType }, navArgument("number") { type = NavType.StringType })) { e ->
                    DocFormScreen(vm, e.arguments!!.getString("kind")!!, e.arguments!!.getString("number")) { nav.popBackStack() }
                }
                composable("items") { ItemsScreen(vm, onNew = { nav.navigate("itemform") }, onEdit = { nav.navigate("itemform/$it") }) }
                composable("itemform") { ItemFormScreen(vm, null) { nav.popBackStack() } }
                composable("itemform/{id}", arguments = listOf(navArgument("id") { type = NavType.IntType })) { e -> ItemFormScreen(vm, e.arguments!!.getInt("id")) { nav.popBackStack() } }
                composable("contacts") { ContactsScreen(vm, onNew = { nav.navigate("contactform") }, onEdit = { nav.navigate("contactform/$it") }) }
                composable("contactform") { ContactFormScreen(vm, null) { nav.popBackStack() } }
                composable("contactform/{id}", arguments = listOf(navArgument("id") { type = NavType.IntType })) { e -> ContactFormScreen(vm, e.arguments!!.getInt("id")) { nav.popBackStack() } }
                composable("taxes") { TaxesScreen(vm) }
                composable("expenses") { ExpensesScreen(vm, onNew = { nav.navigate("expenseform") }) }
                composable("expenseform") { ExpenseFormScreen(vm) { nav.popBackStack() } }
                composable("payments/{type}", arguments = listOf(navArgument("type") { type = NavType.StringType })) { e -> PaymentsScreen(vm, e.arguments!!.getString("type")!!) }
                composable("banking") { BankingScreen(vm, onOpenAccount = { nav.navigate("bankaccount/$it") }, onNewAccount = { nav.navigate("bankaccountform") }) }
                composable("bankaccountform") { BankAccountFormScreen(vm) { nav.popBackStack() } }
                composable("bankaccount/{id}", arguments = listOf(navArgument("id") { type = NavType.IntType })) { e -> BankTxnsScreen(vm, e.arguments!!.getInt("id")) }
                composable("accounting") { AccountingScreen(vm, onOpenLedger = { nav.navigate("ledger/$it") }, onOpenJournals = { nav.navigate("journals") }) }
                composable("ledger/{id}", arguments = listOf(navArgument("id") { type = NavType.IntType })) { e -> LedgerScreen(vm, e.arguments!!.getInt("id")) }
                composable("journals") { JournalsScreen(vm) }
                composable("vat") { VatScreen(vm) }
                composable("reports") { ReportsScreen(vm) { slug -> nav.navigate("report/$slug") } }
                composable("report/{slug}", arguments = listOf(navArgument("slug") { type = NavType.StringType })) { e -> ReportDetailScreen(vm, e.arguments!!.getString("slug")!!) }
                composable("recurring") { RecurringScreen(vm, onNew = { nav.navigate("recurringform") }) }
                composable("recurringform") { RecurringFormScreen(vm) { nav.popBackStack() } }
                composable("users") { CompanyUsersScreen(vm) }
                composable("subscription") { SubscriptionScreen(vm) }
                composable("settings") { CompanySettingsScreen(vm) }
                composable("fatoora") { FatooraScreen(vm) }
                composable("appearance") { AppearanceScreen(vm) }
                composable("more") { MoreScreen { route -> nav.navigate(route) } }
            }
        }
    }
}

@Composable
private fun MoreScreen(onOpen: (String) -> Unit) {
    val c = MizanTheme.colors
    val tiles = listOf(
        Triple("docs/credit", R.string.credit_notes, Icons.Filled.ReceiptLong),
        Triple("docs/vendorcredit", R.string.vendor_credits, Icons.Filled.Receipt),
        Triple("docs/quote", R.string.quotes, Icons.Filled.Description),
        Triple("docs/challan", R.string.challans, Icons.Filled.LocalShipping),
        Triple("expenses", R.string.expenses, Icons.Filled.MonetizationOn),
        Triple("payments/received", R.string.payments_received, Icons.Filled.Wallet),
        Triple("payments/made", R.string.payments_made, Icons.Filled.AccountBalanceWallet),
        Triple("items", R.string.items, Icons.Filled.Inventory),
        Triple("contacts", R.string.contacts, Icons.Filled.Contacts),
        Triple("recurring", R.string.recurring, Icons.Filled.Repeat),
        Triple("accounting", R.string.accounting, Icons.Filled.Book),
        Triple("vat", R.string.vat_return, Icons.Filled.Percent),
        Triple("reports", R.string.reports, Icons.Filled.Assessment),
        Triple("taxes", R.string.taxes, Icons.Filled.Percent),
        Triple("fatoora", R.string.fatoora, Icons.Filled.Verified),
        Triple("users", R.string.users, Icons.Filled.People),
        Triple("subscription", R.string.subscription, Icons.Filled.Business),
        Triple("settings", R.string.settings, Icons.Filled.Settings),
        Triple("appearance", R.string.appearance, Icons.Filled.Apps),
        Triple("dashboard", R.string.dashboard, Icons.Filled.Dashboard)
    )
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Text(stringResource(R.string.more), fontSize = 20.sp, fontWeight = FontWeight.Bold, color = c.ink)
        Spacer(Modifier.height(12.dp))
        LazyVerticalGrid(columns = GridCells.Fixed(3), verticalArrangement = Arrangement.spacedBy(10.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            items(tiles) { (route, label, icon) ->
                Column(
                    Modifier.clip(RoundedCornerShape(16.dp)).background(c.surface)
                        .clickable(
                            interactionSource = remember { MutableInteractionSource() },
                            indication = ripple(color = c.blueSoft)
                        ) { onOpen(route) }
                        .padding(vertical = 14.dp, horizontal = 6.dp),
                    horizontalAlignment = Alignment.CenterHorizontally
                ) {
                    Icon(icon, contentDescription = null, tint = c.blueDark)
                    Spacer(Modifier.height(6.dp))
                    Text(stringResource(label), fontSize = 11.sp, color = c.ink, fontWeight = FontWeight.Medium)
                }
            }
        }
    }
}

@Composable
private fun AdminShell(vm: MizanViewModel) {
    val nav = rememberNavController()
    val entry by nav.currentBackStackEntryAsState()
    val current = entry?.destination?.route
    val tabs = listOf(
        Tab("admin/dashboard", R.string.dashboard, Icons.Filled.Home),
        Tab("admin/tenants", R.string.tenants, Icons.Filled.Business),
        Tab("admin/users", R.string.users, Icons.Filled.People),
        Tab("admin/plans", R.string.plans, Icons.Filled.Wallet),
        Tab("admin/content", R.string.more, Icons.Filled.MoreHoriz)
    )
    Scaffold(
        containerColor = MizanTheme.colors.background,
        bottomBar = {
            BottomBar(tabs, current) { route ->
                nav.navigate(route) { popUpTo("admin/dashboard") { inclusive = false }; launchSingleTop = true }
            }
        }
    ) { pad ->
        Box(Modifier.fillMaxSize().padding(pad)) {
            NavHost(nav, startDestination = "admin/dashboard") {
                composable("admin/dashboard") { AdminDashboardScreen(vm) }
                composable("admin/tenants") { AdminTenantsScreen(vm) }
                composable("admin/users") { AdminUsersScreen(vm) }
                composable("admin/plans") { AdminPlansScreen(vm) }
                composable("admin/content") { AdminContentScreen(vm) }
            }
        }
    }
}
