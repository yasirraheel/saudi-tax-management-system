package com.shahabtech.mizan.nav

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AccountBalance
import androidx.compose.material.icons.filled.AccountBalanceWallet
import androidx.compose.material.icons.filled.Apps
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.Assessment
import androidx.compose.material.icons.filled.Book
import androidx.compose.material.icons.filled.Business
import androidx.compose.material.icons.filled.Contacts
import androidx.compose.material.icons.filled.Dashboard
import androidx.compose.material.icons.filled.Description
import androidx.compose.material.icons.filled.Folder
import androidx.compose.material.icons.filled.ExitToApp
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Inventory
import androidx.compose.material.icons.filled.LocalOffer
import androidx.compose.material.icons.filled.LocalShipping
import androidx.compose.material.icons.filled.Menu
import androidx.compose.material.icons.filled.MenuBook
import androidx.compose.material.icons.filled.MonetizationOn
import androidx.compose.material.icons.filled.MoreHoriz
import androidx.compose.material.icons.filled.MoreVert
import androidx.compose.material.icons.filled.People
import androidx.compose.material.icons.filled.Percent
import androidx.compose.material.icons.filled.Receipt
import androidx.compose.material.icons.filled.ReceiptLong
import androidx.compose.material.icons.filled.Repeat
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.material.icons.filled.Settings
import androidx.compose.material.icons.filled.TrendingDown
import androidx.compose.material.icons.filled.TrendingUp
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.filled.Wallet
import androidx.compose.material3.DrawerValue
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.ModalDrawerSheet
import androidx.compose.material3.ModalNavigationDrawer
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.rememberDrawerState
import androidx.compose.material3.ripple
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.RectangleShape
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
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
import com.shahabtech.mizan.ui.admin.AdminLeadsScreen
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
import com.shahabtech.mizan.ui.screens.FilesScreen
import com.shahabtech.mizan.ui.screens.BudgetsScreen
import com.shahabtech.mizan.ui.screens.LogTimeScreen
import com.shahabtech.mizan.ui.screens.TimesheetsScreen
import com.shahabtech.mizan.ui.screens.ProjectFormScreen
import com.shahabtech.mizan.ui.screens.ProjectsScreen
import com.shahabtech.mizan.ui.screens.RecurringScreen
import com.shahabtech.mizan.ui.screens.ReportDetailScreen
import com.shahabtech.mizan.ui.screens.ReportsScreen
import com.shahabtech.mizan.ui.screens.SubscriptionScreen
import com.shahabtech.mizan.ui.screens.TaxesScreen
import com.shahabtech.mizan.ui.screens.VatScreen
import kotlinx.coroutines.launch

data class Tab(val route: String, val label: Int, val icon: ImageVector)

data class DrawerEntry(val route: String, val label: String, val icon: ImageVector)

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
                        Text(stringResource(tab.label), fontSize = 10.sp, fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium, color = if (selected) c.ink else c.inkSoft, maxLines = 1, softWrap = false)
                    }
                }
            }
        }
    }
}

/** The one top bar used on every screen: drawer/back on the left, title, three-dot menu on the right. */
@Composable
private fun MizanTopBar(title: String, isDetail: Boolean, onNavIcon: () -> Unit, menuItems: List<Pair<String, () -> Unit>>) {
    val c = MizanTheme.colors
    var menuOpen by remember { mutableStateOf(false) }
    // Same color as the screen and status bar, so the bar merges with the app instead of sitting on it.
    Column(Modifier.fillMaxWidth().background(c.background)) {
        Row(
            Modifier.fillMaxWidth().height(56.dp).padding(horizontal = 6.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            IconButton(onClick = onNavIcon) {
                Icon(if (isDetail) Icons.Filled.ArrowBack else Icons.Filled.Menu, contentDescription = null, tint = c.ink)
            }
            Text(
                title, fontSize = 18.sp, fontWeight = FontWeight.SemiBold, color = c.ink,
                maxLines = 1, overflow = TextOverflow.Ellipsis, modifier = Modifier.weight(1f)
            )
            Box {
                IconButton(onClick = { menuOpen = true }) {
                    Icon(Icons.Filled.MoreVert, contentDescription = null, tint = c.ink)
                }
                DropdownMenu(expanded = menuOpen, onDismissRequest = { menuOpen = false }, modifier = Modifier.background(c.surface)) {
                    menuItems.forEach { (label, action) ->
                        DropdownMenuItem(
                            text = { Text(label, color = c.ink, maxLines = 1) },
                            onClick = { menuOpen = false; action() }
                        )
                    }
                }
            }
        }
        Box(Modifier.fillMaxWidth().height(3.dp).background(c.gold))
    }
}

/** Drawer body: brand header, grouped module links, sign out pinned at the bottom. */
@Composable
private fun MizanDrawerContent(
    headerTitle: String,
    headerSub: String,
    groups: List<Pair<String?, List<DrawerEntry>>>,
    currentKey: String?,
    onNavigate: (String) -> Unit,
    onSignOut: () -> Unit
) {
    val c = MizanTheme.colors
    Column(Modifier.fillMaxHeight()) {
        Column(Modifier.fillMaxWidth().padding(18.dp)) {
            // Brand mark: green tile with the M letter, wordmark beside it, gold/green tagline under it.
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box(
                    Modifier.height(46.dp).width(46.dp).clip(RoundedCornerShape(13.dp)).background(c.green),
                    contentAlignment = Alignment.Center
                ) {
                    Text("M", fontSize = 25.sp, fontWeight = FontWeight.ExtraBold, color = c.ink)
                }
                Spacer(Modifier.width(12.dp))
                Column {
                    Text(stringResource(R.string.app_name), fontSize = 19.sp, fontWeight = FontWeight.ExtraBold, color = c.ink, maxLines = 1)
                    Text(
                        "Accounting & VAT", fontSize = 11.sp, fontWeight = FontWeight.SemiBold,
                        color = if (c.isDark) c.gold else c.greenDark, maxLines = 1
                    )
                }
            }
            Spacer(Modifier.height(14.dp))
            Text(headerTitle, fontWeight = FontWeight.Bold, color = c.ink, maxLines = 1, overflow = TextOverflow.Ellipsis)
            if (headerSub.isNotBlank()) {
                Text(headerSub, color = c.inkSoft, fontSize = 12.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
            }
        }
        Box(Modifier.fillMaxWidth().height(1.dp).background(c.border))
        LazyColumn(Modifier.weight(1f).padding(vertical = 8.dp)) {
            groups.forEach { (header, entries) ->
                if (header != null) {
                    item {
                        Text(
                            header.uppercase(), fontSize = 11.sp, fontWeight = FontWeight.Bold, color = c.inkSoft,
                            modifier = Modifier.padding(start = 22.dp, end = 16.dp, top = 14.dp, bottom = 4.dp), maxLines = 1
                        )
                    }
                }
                items(entries) { e ->
                    val selected = e.route == currentKey
                    Row(
                        Modifier.fillMaxWidth().padding(horizontal = 10.dp, vertical = 2.dp)
                            .clip(RoundedCornerShape(12.dp))
                            .background(if (selected) c.green else c.background)
                            .clickable(
                                interactionSource = remember { MutableInteractionSource() },
                                indication = ripple(color = c.blueSoft)
                            ) { onNavigate(e.route) }
                            .padding(horizontal = 12.dp, vertical = 11.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Icon(e.icon, contentDescription = null, tint = if (selected) c.ink else c.inkSoft, modifier = Modifier.height(20.dp))
                        Spacer(Modifier.width(12.dp))
                        Text(
                            e.label, fontSize = 14.sp,
                            fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
                            color = c.ink, maxLines = 1, overflow = TextOverflow.Ellipsis
                        )
                    }
                }
            }
        }
        Box(Modifier.fillMaxWidth().height(1.dp).background(c.border))
        Row(
            Modifier.fillMaxWidth()
                .clickable(
                    interactionSource = remember { MutableInteractionSource() },
                    indication = ripple(color = c.blueSoft)
                ) { onSignOut() }
                .padding(horizontal = 22.dp, vertical = 15.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Icon(Icons.Filled.ExitToApp, contentDescription = null, tint = c.magentaDark, modifier = Modifier.height(20.dp))
            Spacer(Modifier.width(12.dp))
            Text(stringResource(R.string.sign_out), fontSize = 14.sp, fontWeight = FontWeight.SemiBold, color = c.magentaDark, maxLines = 1)
        }
    }
}

/**
 * The single shared shell for the whole app. Every screen lives inside it, so the
 * top bar, the navigation drawer and the bottom bar are present and identical everywhere.
 */
@Composable
private fun MizanShell(
    tabs: List<Tab>,
    drawerGroups: List<Pair<String?, List<DrawerEntry>>>,
    headerTitle: String,
    headerSub: String,
    title: String,
    isDetail: Boolean,
    currentTab: String?,
    currentDrawerKey: String?,
    onTopNavigate: (String) -> Unit,
    onBack: () -> Unit,
    menuItems: List<Pair<String, () -> Unit>>,
    onSignOut: () -> Unit,
    content: @Composable () -> Unit
) {
    val c = MizanTheme.colors
    val drawerState = rememberDrawerState(DrawerValue.Closed)
    val scope = rememberCoroutineScope()
    ModalNavigationDrawer(
        drawerState = drawerState,
        drawerContent = {
            ModalDrawerSheet(
                modifier = Modifier.width(300.dp),
                // Square corners and the same color as the top bar, so the drawer reads as one piece with it.
                drawerShape = RectangleShape,
                drawerContainerColor = c.background,
                drawerContentColor = c.ink
            ) {
                MizanDrawerContent(
                    headerTitle, headerSub, drawerGroups, currentDrawerKey,
                    onNavigate = { route -> scope.launch { drawerState.close() }; onTopNavigate(route) },
                    onSignOut = { scope.launch { drawerState.close() }; onSignOut() }
                )
            }
        }
    ) {
        Scaffold(
            containerColor = c.background,
            topBar = {
                MizanTopBar(title, isDetail, onNavIcon = {
                    if (isDetail) onBack() else scope.launch { drawerState.open() }
                }, menuItems)
            },
            bottomBar = { BottomBar(tabs, currentTab, onTopNavigate) }
        ) { pad ->
            Box(Modifier.fillMaxSize().padding(pad)) { content() }
        }
    }
}

private fun docPlural(kind: String): String = when (kind) {
    "invoice" -> "Invoices"
    "bill" -> "Bills"
    "credit" -> "Credit Notes"
    "vendorcredit" -> "Vendor Credits"
    "quote" -> "Quotes"
    "challan" -> "Delivery Challans"
    else -> "Documents"
}

private fun docSingular(kind: String): String = when (kind) {
    "invoice" -> "Invoice"
    "bill" -> "Bill"
    "credit" -> "Credit Note"
    "vendorcredit" -> "Vendor Credit"
    "quote" -> "Quote"
    "challan" -> "Delivery Challan"
    else -> "Document"
}

@Composable
private fun UserShell(vm: MizanViewModel) {
    val nav = rememberNavController()
    val entry by nav.currentBackStackEntryAsState()
    val pattern = entry?.destination?.route
    val kind = entry?.arguments?.getString("kind")
    val number = entry?.arguments?.getString("number")
    val payType = entry?.arguments?.getString("type")
    val session by vm.session.collectAsState()

    val tabs = listOf(
        Tab("dashboard", R.string.dashboard, Icons.Filled.Home),
        Tab("docs/invoice", R.string.sales, Icons.Filled.TrendingUp),
        Tab("docs/bill", R.string.purchases, Icons.Filled.TrendingDown),
        Tab("banking", R.string.banking, Icons.Filled.AccountBalance),
        Tab("more", R.string.more, Icons.Filled.MoreHoriz)
    )

    fun goTop(route: String) {
        // No saveState/restoreState here on purpose: with them, routes that share one
        // pattern (docs/{kind}, payments/{type}) kept the first opened arguments, so
        // Purchases opened Sales and Quotes opened Invoices.
        // launchSingleTop has the same trap: it compares the route PATTERN, so
        // navigating docs/invoice -> docs/bill was swallowed and the old kind stayed.
        // popUpTo already prevents duplicates, so only keep singleTop for the
        // start destination itself; parameterized routes always get a fresh entry.
        val parameterized = route.startsWith("docs/") || route.startsWith("payments/")
        nav.navigate(route) {
            popUpTo(nav.graph.startDestinationId)
            launchSingleTop = !parameterized
        }
    }

    val drawerGroups: List<Pair<String?, List<DrawerEntry>>> = listOf(
        null to listOf(
            DrawerEntry("dashboard", stringResource(R.string.dashboard), Icons.Filled.Home)
        ),
        "Items" to listOf(
            DrawerEntry("items", stringResource(R.string.items), Icons.Filled.Inventory)
        ),
        "Sales" to listOf(
            DrawerEntry("contacts", stringResource(R.string.customers), Icons.Filled.Contacts),
            DrawerEntry("docs/quote", stringResource(R.string.quotes), Icons.Filled.Description),
            DrawerEntry("docs/invoice", "Invoices", Icons.Filled.TrendingUp),
            DrawerEntry("recurring", stringResource(R.string.recurring_inv), Icons.Filled.Repeat),
            DrawerEntry("docs/challan", stringResource(R.string.challans), Icons.Filled.LocalShipping),
            DrawerEntry("payments/received", stringResource(R.string.payments_received), Icons.Filled.Wallet),
            DrawerEntry("docs/credit", stringResource(R.string.credit_notes), Icons.Filled.ReceiptLong)
        ),
        "Purchases" to listOf(
            DrawerEntry("contacts", stringResource(R.string.vendors), Icons.Filled.Contacts),
            DrawerEntry("expenses", stringResource(R.string.expenses), Icons.Filled.MonetizationOn),
            DrawerEntry("docs/bill", "Bills", Icons.Filled.TrendingDown),
            DrawerEntry("payments/made", stringResource(R.string.payments_made), Icons.Filled.AccountBalanceWallet),
            DrawerEntry("docs/vendorcredit", stringResource(R.string.vendor_credits), Icons.Filled.Receipt)
        ),
        "Time Tracking" to listOf(
            DrawerEntry("projects", stringResource(R.string.projects), Icons.Filled.Folder),
            DrawerEntry("timesheets", stringResource(R.string.timesheet), Icons.Filled.Schedule)
        ),
        "Banking" to listOf(
            DrawerEntry("banking", stringResource(R.string.banking), Icons.Filled.AccountBalance)
        ),
        "Accounting" to listOf(
            DrawerEntry("accounting", stringResource(R.string.accounting), Icons.Filled.Book),
            DrawerEntry("journals", "Journals", Icons.Filled.MenuBook),
            DrawerEntry("vat", stringResource(R.string.vat_return), Icons.Filled.Percent),
            DrawerEntry("budgets", stringResource(R.string.budgets), Icons.Filled.Assessment),
            DrawerEntry("taxes", stringResource(R.string.taxes), Icons.Filled.LocalOffer)
        ),
        "Reports" to listOf(
            DrawerEntry("reports", stringResource(R.string.reports), Icons.Filled.Assessment),
            DrawerEntry("files", stringResource(R.string.documents), Icons.Filled.Folder)
        ),
        "Company" to listOf(
            DrawerEntry("fatoora", stringResource(R.string.fatoora), Icons.Filled.Verified),
            DrawerEntry("users", stringResource(R.string.users), Icons.Filled.People),
            DrawerEntry("subscription", stringResource(R.string.subscription), Icons.Filled.Business),
            DrawerEntry("settings", stringResource(R.string.settings), Icons.Filled.Settings),
            DrawerEntry("appearance", stringResource(R.string.appearance), Icons.Filled.Apps)
        )
    )

    val title = when (pattern) {
        "dashboard" -> stringResource(R.string.dashboard)
        "docs/{kind}" -> docPlural(kind ?: "")
        "doc/{kind}/{number}" -> number ?: docSingular(kind ?: "")
        "docform/{kind}" -> "New ${docSingular(kind ?: "")}"
        "docform/{kind}/{number}" -> "Edit ${docSingular(kind ?: "")}"
        "items" -> stringResource(R.string.items)
        "itemform" -> "New Item"
        "itemform/{id}" -> "Edit Item"
        "contacts" -> stringResource(R.string.contacts)
        "contactform" -> "New Contact"
        "contactform/{id}" -> "Edit Contact"
        "taxes" -> stringResource(R.string.taxes)
        "expenses" -> stringResource(R.string.expenses)
        "expenseform" -> "New Expense"
        "payments/{type}" -> stringResource(if (payType == "received") R.string.payments_received else R.string.payments_made)
        "banking" -> stringResource(R.string.banking)
        "bankaccountform" -> "New Bank Account"
        "bankaccount/{id}" -> "Bank Transactions"
        "accounting" -> stringResource(R.string.accounting)
        "ledger/{id}" -> "Ledger"
        "journals" -> "Journals"
        "vat" -> stringResource(R.string.vat_return)
        "reports" -> stringResource(R.string.reports)
        "report/{slug}" -> "Report"
        "recurring" -> stringResource(R.string.recurring)
        "recurringform" -> "New Recurring Profile"
        "recurringform/{id}" -> "Edit Recurring Profile"
        "projects" -> stringResource(R.string.projects)
        "projectform" -> "New Project"
        "projectform/{id}" -> "Edit Project"
        "timesheets" -> stringResource(R.string.timesheet)
        "logtime" -> stringResource(R.string.log_time)
        "logtime/{id}" -> "Edit Time Entry"
        "budgets" -> stringResource(R.string.budgets)
        "files" -> stringResource(R.string.documents)
        "users" -> stringResource(R.string.users)
        "subscription" -> stringResource(R.string.subscription)
        "settings" -> stringResource(R.string.settings)
        "fatoora" -> "Fatoora E-Invoicing"
        "appearance" -> stringResource(R.string.appearance)
        "more" -> stringResource(R.string.more)
        else -> stringResource(R.string.app_name)
    }

    val detailPatterns = setOf(
        "doc/{kind}/{number}", "docform/{kind}", "docform/{kind}/{number}",
        "itemform", "itemform/{id}", "contactform", "contactform/{id}", "expenseform",
        "bankaccountform", "bankaccount/{id}", "ledger/{id}", "journals", "report/{slug}", "recurringform",
        "recurringform/{id}", "projectform", "projectform/{id}", "logtime", "logtime/{id}"
    )
    val isDetail = pattern in detailPatterns

    val currentTab = when {
        pattern == "dashboard" -> "dashboard"
        pattern == "banking" || pattern == "bankaccount/{id}" || pattern == "bankaccountform" -> "banking"
        kind == "invoice" -> "docs/invoice"
        kind == "bill" -> "docs/bill"
        pattern == "more" -> "more"
        pattern in detailPatterns -> "more"
        else -> "more"
    }

    val currentDrawerKey = when (pattern) {
        "docs/{kind}", "doc/{kind}/{number}", "docform/{kind}", "docform/{kind}/{number}" -> "docs/${kind ?: ""}"
        "payments/{type}" -> "payments/${payType ?: "received"}"
        "bankaccount/{id}", "bankaccountform" -> "banking"
        "ledger/{id}", "journals" -> if (pattern == "journals") "journals" else "accounting"
        "report/{slug}" -> "reports"
        "itemform", "itemform/{id}" -> "items"
        "contactform", "contactform/{id}" -> "contacts"
        "expenseform" -> "expenses"
        "recurringform", "recurringform/{id}" -> "recurring"
        "projectform", "projectform/{id}" -> "projects"
        "logtime", "logtime/{id}" -> "timesheets"
        else -> pattern
    }

    val menuItems = listOf(
        stringResource(R.string.appearance) to { goTop("appearance") },
        stringResource(R.string.settings) to { goTop("settings") },
        stringResource(R.string.sign_out) to { vm.logout {} }
    )

    MizanShell(
        tabs = tabs,
        drawerGroups = drawerGroups,
        headerTitle = session.companyName.ifBlank { session.userName },
        headerSub = session.userEmail,
        title = title,
        isDetail = isDetail,
        currentTab = currentTab,
        currentDrawerKey = currentDrawerKey,
        onTopNavigate = { goTop(it) },
        onBack = { nav.popBackStack() },
        menuItems = menuItems,
        onSignOut = { vm.logout {} }
    ) {
        NavHost(nav, startDestination = "dashboard") {
            composable("dashboard") { DashboardScreen(vm) { n -> nav.navigate("doc/invoice/$n") } }
            composable("docs/{kind}", arguments = listOf(navArgument("kind") { type = NavType.StringType })) { e ->
                val k = e.arguments!!.getString("kind")!!
                DocListScreen(vm, k, onOpen = { n -> nav.navigate("doc/$k/$n") }, onNew = { nav.navigate("docform/$k") })
            }
            composable("doc/{kind}/{number}", arguments = listOf(navArgument("kind") { type = NavType.StringType }, navArgument("number") { type = NavType.StringType })) { e ->
                val k = e.arguments!!.getString("kind")!!
                val n = e.arguments!!.getString("number")!!
                DocDetailScreen(vm, k, n,
                    onEdit = { nav.navigate("docform/$k/$n") },
                    onBack = { nav.popBackStack() },
                    onOpenDoc = { kk, nn -> nav.navigate("doc/$kk/$nn") })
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
            composable("recurring") { RecurringScreen(vm, onNew = { nav.navigate("recurringform") }, onEdit = { nav.navigate("recurringform/$it") }) }
            composable("recurringform") { RecurringFormScreen(vm, null) { nav.popBackStack() } }
            composable("recurringform/{id}", arguments = listOf(navArgument("id") { type = NavType.IntType })) { e -> RecurringFormScreen(vm, e.arguments!!.getInt("id")) { nav.popBackStack() } }
            composable("projects") { ProjectsScreen(vm, onNew = { nav.navigate("projectform") }, onEdit = { nav.navigate("projectform/$it") }) }
            composable("projectform") { ProjectFormScreen(vm, null) { nav.popBackStack() } }
            composable("projectform/{id}", arguments = listOf(navArgument("id") { type = NavType.IntType })) { e -> ProjectFormScreen(vm, e.arguments!!.getInt("id")) { nav.popBackStack() } }
            composable("timesheets") { TimesheetsScreen(vm, onNew = { nav.navigate("logtime") }, onEdit = { nav.navigate("logtime/$it") }) }
            composable("logtime") { LogTimeScreen(vm, null) { nav.popBackStack() } }
            composable("logtime/{id}", arguments = listOf(navArgument("id") { type = NavType.IntType })) { e -> LogTimeScreen(vm, e.arguments!!.getInt("id")) { nav.popBackStack() } }
            composable("budgets") { BudgetsScreen(vm) }
            composable("files") { FilesScreen(vm) }
            composable("users") { CompanyUsersScreen(vm) }
            composable("subscription") { SubscriptionScreen(vm) }
            composable("settings") { CompanySettingsScreen(vm) }
            composable("fatoora") { FatooraScreen(vm) }
            composable("appearance") { AppearanceScreen(vm) }
            composable("more") { MoreScreen { route -> nav.navigate(route) } }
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
        Triple("taxes", R.string.taxes, Icons.Filled.LocalOffer),
        Triple("fatoora", R.string.fatoora, Icons.Filled.Verified),
        Triple("users", R.string.users, Icons.Filled.People),
        Triple("subscription", R.string.subscription, Icons.Filled.Business),
        Triple("settings", R.string.settings, Icons.Filled.Settings),
        Triple("appearance", R.string.appearance, Icons.Filled.Apps),
        Triple("dashboard", R.string.dashboard, Icons.Filled.Dashboard)
    )
    Column(Modifier.fillMaxSize().padding(16.dp)) {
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
                    // Tile labels always stay on one line; long labels truncate.
                    Text(stringResource(label), fontSize = 11.sp, color = c.ink, fontWeight = FontWeight.Medium, maxLines = 1, softWrap = false, overflow = TextOverflow.Ellipsis)
                }
            }
        }
    }
}

@Composable
private fun AdminShell(vm: MizanViewModel) {
    val nav = rememberNavController()
    val entry by nav.currentBackStackEntryAsState()
    val pattern = entry?.destination?.route
    val session by vm.session.collectAsState()

    val tabs = listOf(
        Tab("admin/dashboard", R.string.dashboard, Icons.Filled.Home),
        Tab("admin/tenants", R.string.tenants, Icons.Filled.Business),
        Tab("admin/users", R.string.users, Icons.Filled.People),
        Tab("admin/plans", R.string.plans, Icons.Filled.Wallet),
        Tab("admin/content", R.string.more, Icons.Filled.MoreHoriz)
    )

    fun goTop(route: String) {
        nav.navigate(route) {
            popUpTo(nav.graph.startDestinationId)
            launchSingleTop = true
        }
    }

    val drawerGroups: List<Pair<String?, List<DrawerEntry>>> = listOf(
        null to listOf(
            DrawerEntry("admin/dashboard", stringResource(R.string.dashboard), Icons.Filled.Home)
        ),
        "Manage" to listOf(
            DrawerEntry("admin/tenants", stringResource(R.string.tenants), Icons.Filled.Business),
            DrawerEntry("admin/users", stringResource(R.string.users), Icons.Filled.People),
            DrawerEntry("admin/plans", stringResource(R.string.plans), Icons.Filled.Wallet),
            DrawerEntry("admin/leads", stringResource(R.string.leads), Icons.Filled.Contacts)
        ),
        "Platform" to listOf(
            DrawerEntry("admin/content", stringResource(R.string.content), Icons.Filled.Settings),
            DrawerEntry("appearance", stringResource(R.string.appearance), Icons.Filled.Apps)
        )
    )

    val title = when (pattern) {
        "admin/dashboard" -> stringResource(R.string.dashboard)
        "admin/tenants" -> stringResource(R.string.tenants)
        "admin/users" -> stringResource(R.string.users)
        "admin/plans" -> stringResource(R.string.plans)
        "admin/leads" -> stringResource(R.string.leads)
        "admin/content" -> stringResource(R.string.content)
        "appearance" -> stringResource(R.string.appearance)
        else -> stringResource(R.string.app_name)
    }

    val menuItems = listOf(
        stringResource(R.string.appearance) to { goTop("appearance") },
        stringResource(R.string.sign_out) to { vm.logout {} }
    )

    MizanShell(
        tabs = tabs,
        drawerGroups = drawerGroups,
        headerTitle = "Platform Admin",
        headerSub = session.userEmail,
        title = title,
        isDetail = false,
        currentTab = pattern,
        currentDrawerKey = pattern,
        onTopNavigate = { goTop(it) },
        onBack = { nav.popBackStack() },
        menuItems = menuItems,
        onSignOut = { vm.logout {} }
    ) {
        NavHost(nav, startDestination = "admin/dashboard") {
            composable("admin/dashboard") { AdminDashboardScreen(vm) { goTop("admin/tenants") } }
            composable("admin/tenants") { AdminTenantsScreen(vm) }
            composable("admin/users") { AdminUsersScreen(vm) }
            composable("admin/plans") { AdminPlansScreen(vm) }
            composable("admin/leads") { AdminLeadsScreen(vm) }
            composable("admin/content") { AdminContentScreen(vm) }
            composable("appearance") { AppearanceScreen(vm) }
        }
    }
}
