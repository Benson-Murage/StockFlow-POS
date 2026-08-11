import AppBar from "@mui/material/AppBar";
import Box from "@mui/material/Box";
import CssBaseline from "@mui/material/CssBaseline";
import Divider from "@mui/material/Divider";
import Drawer from "@mui/material/Drawer";
import IconButton from "@mui/material/IconButton";
import List from "@mui/material/List";
import ListItem from "@mui/material/ListItem";
import ListItemButton from "@mui/material/ListItemButton";
import ListItemIcon from "@mui/material/ListItemIcon";
import ListItemText from "@mui/material/ListItemText";
import MenuIcon from "@mui/icons-material/Menu";
import Toolbar from "@mui/material/Toolbar";
import Typography from "@mui/material/Typography";
import Grid from "@mui/material/Grid";
import Button from "@mui/material/Button";
import { MenuItem } from "@mui/material";
import React, { useState, useEffect } from "react";
import { Link, usePage, router } from "@inertiajs/react";
import InventoryIcon from "@mui/icons-material/Inventory";
import DashboardIcon from "@mui/icons-material/Dashboard";
import PaidIcon from "@mui/icons-material/Paid";
import ManageAccountsIcon from "@mui/icons-material/ManageAccounts";
import AddShoppingCartIcon from "@mui/icons-material/AddShoppingCart";
import StoreIcon from "@mui/icons-material/Store";
import AccountTreeIcon from "@mui/icons-material/AccountTree";
import PointOfSaleIcon from "@mui/icons-material/PointOfSale";
import CustomerIcon from "@mui/icons-material/PeopleAlt";
import VendorIcon from "@mui/icons-material/ContactEmergency";
import SettingsIcon from "@mui/icons-material/Settings";
import PaymentsIcon from "@mui/icons-material/Payments";
import AccountBalanceWalletIcon from "@mui/icons-material/AccountBalanceWallet";
import LogoutIcon from "@mui/icons-material/Logout";
import ShoppingCartCheckoutIcon from "@mui/icons-material/ShoppingCartCheckout";
import PeopleIcon from "@mui/icons-material/People";
import Tooltip from "@mui/material/Tooltip";
import Collapse from "@mui/material/Collapse";
import PhoneForwardedIcon from "@mui/icons-material/PhoneForwarded";
import WorkIcon from "@mui/icons-material/Work";
import ExpandLess from "@mui/icons-material/ExpandLess";
import ExpandMore from "@mui/icons-material/ExpandMore";
import AssessmentIcon from "@mui/icons-material/Assessment";
import BadgeIcon from "@mui/icons-material/Badge";
import ReceiptIcon from '@mui/icons-material/Receipt';
import PermMediaIcon from '@mui/icons-material/PermMedia';
import HistoryIcon from '@mui/icons-material/History';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faMoneyCheck, faFileInvoice, faBoxesStacked, faPercent } from "@fortawesome/free-solid-svg-icons";
import ArrowBackIcon from '@mui/icons-material/ArrowBack';
import Breadcrumbs from "@mui/material/Breadcrumbs";
import NavigateNextIcon from "@mui/icons-material/NavigateNext";
import Ticker from "@/Components/Ticker";
import stockflowposLogo from "@/stockflowpos.png";
const drawerWidth = 240;

const segmentNames = {
    'dashboard': 'Dashboard',
    'pos': 'POS',
    'products': 'Products',
    'sales': 'Sales',
    'purchases': 'Purchases',
    'customers': 'Customers',
    'vendors': 'Suppliers',
    'inventory': 'Inventory',
    'collections': 'Collections',
    'expenses': 'Expenses',
    'charges': 'Charges/Tax',
    'quotations': 'Quotations',
    'reloads': 'Reloads',
    'cheques': 'Cheques',
    'sold-items': 'Sold Items',
    'payments': 'Payments',
    'stores': 'Stores',
    'employees': 'Employees',
    'payroll': 'Payroll',
    'media': 'Media',
    'settings': 'Settings',
    'profile': 'Profile',
    'users': 'Users',
    'user': 'User',
    'audit-log': 'Audit Log',
    'reports': 'Reports',
    'editor': 'Editor',
    'create': 'Create',
    'edit': 'Edit',
    'log': 'Log',
};

function AuthenticatedLayout({ header, children, ...props }) {
    const user = usePage().props.auth.user;
    const shop_name = usePage().props.settings.shop_name;
    const modules = usePage().props.modules;
    const pageLabel = usePage().props.pageLabel;
    const pathname = usePage().url.split('?')[0];
    const permissions = usePage().props.userPermissions;
    const settings = usePage().props.settings;

    const themeSettings = (() => {
        try {
            return JSON.parse(settings.theme_settings || '{}');
        } catch {
            return {};
        }
    })();

    const pathSegments = pathname.split('/').filter(Boolean);

    const breadcrumbs = pathSegments.map((segment, index) => {
        const href = '/' + pathSegments.slice(0, index + 1).join('/');
        const name = segmentNames[segment] || segment;
        return { href, name, isLast: index === pathSegments.length - 1 };
    });

    const showBackButton = pathSegments.length > 1;

    useEffect(() => {
        const root = document.documentElement;
        if (themeSettings.primary_color) root.style.setProperty('--theme-primary', themeSettings.primary_color);
        if (themeSettings.secondary_color) root.style.setProperty('--theme-secondary', themeSettings.secondary_color);
        if (themeSettings.accent_color) root.style.setProperty('--theme-accent', themeSettings.accent_color);
        if (themeSettings.font_family) root.style.setProperty('--theme-font-family', themeSettings.font_family);
        if (themeSettings.layout_density === 'compact') root.style.setProperty('--layout-density', '0.5');
        else if (themeSettings.layout_density === 'spacious') root.style.setProperty('--layout-density', '1.5');
        else root.style.setProperty('--layout-density', '1');
        if (themeSettings.dark_mode === 'on') document.body.classList.add('dark');
        else document.body.classList.remove('dark');
    }, [themeSettings]);

    const [mobileOpen, setMobileOpen] = useState(false);
    const [isClosing, setIsClosing] = useState(false);

    useEffect(() => {
        const childDiv = document.querySelector(".scrollParent");
        if (childDiv) {
            childDiv.setAttribute("data-custom-attribute", "value");
        }
    }, []);

    const handleDrawerClose = () => {
        setIsClosing(true);
        setMobileOpen(false);
    };

    const handleDrawerTransitionEnd = () => {
        setIsClosing(false);
    };

    const handleDrawerToggle = () => {
        if (!isClosing) {
            setMobileOpen(!mobileOpen);
        }
    };

    const [collapse, setCollapse] = useState(false);

    const handleCollapse = () => {
        setCollapse(!collapse);
    };

    const [collapseReports, setCollapseReports] = useState(
        window.location.pathname.startsWith('/reports/')
    );

    useEffect(() => {
        setCollapseReports(pathname.startsWith('/reports/'));
    }, [pathname]);

    const handleCollapseReports = () => {
        setCollapseReports(!collapseReports);
    };

    //Logic to selected menu item
    // const isSelected = (href) => pathname === href || pathname.startsWith(href + '/');
    const isSelected = (href) => {
        const baseHref = href.split("?")[0]; // Extract the base path by removing query parameters
        return pathname === baseHref || pathname.startsWith(baseHref);
    };

    const NavItem = ({ href, icon: Icon, label, open, selected, onClick, icontype }) => (
        <Link preserveScroll href={href}>
            <ListItem disablePadding sx={{ display: "block" }}>
                <ListItemButton
                    selected={selected}
                    sx={[
                        {
                            minHeight: 48,
                            px: 2.5,
                            "&.Mui-selected": {
                                color: "white",
                                backgroundColor: "#1976d2", // Background color when selected
                                "& .MuiListItemIcon-root": {
                                    // Target the icon within the selected state
                                    color: "white", // Icon color when selected
                                },
                            },
                            "&:hover": {
                                color: "white",
                                backgroundColor: "#5f72f5", // Background color on hover
                                "& .MuiListItemIcon-root": {
                                    color: "white", // Icon color on hover
                                },
                            },
                        },
                        open
                            ? { justifyContent: "initial" }
                            : { justifyContent: "center" },
                    ]}
                    onClick={onClick}
                >
                    <ListItemIcon
                        sx={[
                            {
                                minWidth: 0,
                                justifyContent: "center",
                            },
                            open ? { mr: 3 } : { mr: "auto" },
                        ]}
                    >
                        {icontype && icontype === 'fa' ? (
                            <FontAwesomeIcon icon={Icon} size="xl" />
                        ) : (
                            Icon && <Icon />
                        )}
                    </ListItemIcon>
                    <ListItemText
                        primary={label}
                        sx={[open ? { opacity: 1 } : { opacity: 0 }]}
                    />
                </ListItemButton>
            </ListItem>
        </Link>
    );

    const drawer = (
        <>
            <Toolbar sx={{ display: "flex", justifyContent: "center" }}>
                <img
                    src={stockflowposLogo}
                    style={{ objectFit: "contain", height: "100%" }}
                ></img>
            </Toolbar>
            <Divider />
            <List>
                <NavItem
                    href="/dashboard"
                    icon={DashboardIcon}
                    label="Dashboard"
                    open={open}
                    selected={isSelected("/dashboard")}
                />

                {permissions.includes("pos") && (
                    <NavItem
                        href="/pos"
                        icon={PointOfSaleIcon}
                        label="POS"
                        open={open}
                        selected={isSelected("/pos")}
                    />
                )}
                {permissions.includes("products") && (
                    <NavItem
                        href="/products"
                        icon={InventoryIcon}
                        label="Products"
                        open={open}
                        selected={isSelected("/products")}
                    />
                )}

                {permissions.includes("sales") && (
                    <NavItem
                        href="/sales"
                        icon={PaidIcon}
                        label="Sales"
                        open={open}
                        selected={isSelected("/sales")}
                    />
                )}
                <NavItem
                    href="/reports/dailycash"
                    icon={WorkIcon}
                    label="Cash Drawer"
                    open={open}
                    selected={isSelected("/reports/dailycash")}
                />

                {permissions.includes("reports") && (
                    <>
<NavItem
                                href="#"
                                icon={AssessmentIcon}
                                label="Reports"
                                open={open}
                                selected={isSelected("/reports") || isSelected("/reports/")}
                                onClick={(e) => {
                                e.stopPropagation();
                                e.preventDefault();
                                handleCollapseReports();
                            }}
                            />
                        <Collapse in={collapseReports} timeout="auto" unmountOnExit>
                            <List component="div" disablePadding>
                                <NavItem
                                    href="/reports/sales"
                                    icon={null}
                                    label="Sales"
                                    open={open}
                                    selected={isSelected("/reports/sales")}
                                />
                                <NavItem
                                    href="/reports/profit-loss"
                                    icon={null}
                                    label="Profit & Loss"
                                    open={open}
                                    selected={isSelected("/reports/profit-loss")}
                                />
                                <NavItem
                                    href="/reports/inventory-analytics"
                                    icon={null}
                                    label="Inventory"
                                    open={open}
                                    selected={isSelected("/reports/inventory-analytics")}
                                />
                                <NavItem
                                    href="/reports/product-velocity"
                                    icon={null}
                                    label="Product Velocity"
                                    open={open}
                                    selected={isSelected("/reports/product-velocity")}
                                />
                                <NavItem
                                    href="/reports/branch-performance"
                                    icon={null}
                                    label="Branch Performance"
                                    open={open}
                                    selected={isSelected("/reports/branch-performance")}
                                />
                                <NavItem
                                    href="/reports/cashier-performance"
                                    icon={null}
                                    label="Cashier Performance"
                                    open={open}
                                    selected={isSelected("/reports/cashier-performance")}
                                />
                                <NavItem
                                    href="/reports/purchase-analytics"
                                    icon={null}
                                    label="Purchase Analytics"
                                    open={open}
                                    selected={isSelected("/reports/purchase-analytics")}
                                />
                                <NavItem
                                    href="/reports/expense-analytics"
                                    icon={null}
                                    label="Expense Analytics"
                                    open={open}
                                    selected={isSelected("/reports/expense-analytics")}
                                />
                                <NavItem
                                    href="/reports/dailycash"
                                    icon={null}
                                    label="Daily Cash"
                                    open={open}
                                    selected={isSelected("/reports/dailycash")}
                                />
                                <NavItem
                                    href="/reports/builder"
                                    icon={null}
                                    label="Custom Builder"
                                    open={open}
                                    selected={isSelected("/reports/builder")}
                                />
                                <NavItem
                                    href="/reports/scheduled"
                                    icon={null}
                                    label="Scheduled Reports"
                                    open={open}
                                    selected={isSelected("/reports/scheduled")}
                                />
                            </List>
                        </Collapse>
                    </>
                )}

                {permissions.includes("customers") && (
                    <NavItem
                        href="/customers"
                        icon={CustomerIcon}
                        label="Customers"
                        open={open}
                        selected={isSelected("/customers")}
                    />
                )}
                {permissions.includes("vendors") && (
                    <NavItem
                        href="/vendors"
                        icon={VendorIcon}
                        label="Suppliers"
                        open={open}
                        selected={isSelected("/vendors")}
                    />
                )}

                {(permissions.includes("inventory") && modules.includes("Inventory")) && (
                    <NavItem
                        href="/inventory"
                        icon={faBoxesStacked}
                        icontype={'fa'}
                        label="Inventory"
                        open={open}
                        selected={isSelected("/inventory")}
                    />
                )}


                {permissions.includes("collections") && (
                    <NavItem
                        href="/collections"
                        icon={AccountTreeIcon}
                        label="Collections"
                        open={open}
                        selected={isSelected("/collections")}
                    />
                )}

                {permissions.includes("expenses") && (
                    <NavItem
                        href="/expenses"
                        icon={AccountBalanceWalletIcon}
                        label="Expenses"
                        open={open}
                        selected={isSelected("/expenses")}
                    />
                )}

                {permissions.includes("charges") && (
                    <NavItem
                        href="/charges"
                        icon={faPercent}
                        icontype={'fa'}
                        label="Charges/Tax"
                        open={open}
                        selected={isSelected("/charges")}
                    />
                )}

                {permissions.includes("quotations") && (
                    <NavItem
                        href="/quotations"
                        icon={faFileInvoice}
                        icontype={'fa'}
                        label="Quotations"
                        open={open}
                        selected={isSelected("/quotations")}
                    />
                )}

                {(permissions.includes("reloads") && modules.includes("Reloads")) && (
                    <NavItem
                        href="/reloads"
                        icon={PhoneForwardedIcon}
                        label="Reloads"
                        open={open}
                        selected={isSelected("/reloads")}
                    />
                )}

                {(permissions.includes("cheques") && modules.includes("Cheques")) && (
                    <NavItem
                        href="/cheques?status=pending"
                        icon={faMoneyCheck}
                        icontype={'fa'}
                        label="Cheques"
                        open={open}
                        selected={isSelected("/cheques")}
                    />
                )}
                {permissions.includes("sold-items") && (
                    <NavItem
                        href="/sold-items"
                        icon={ShoppingCartCheckoutIcon}
                        label="Sold Items"
                        open={open}
                        selected={isSelected("/sold-items")}
                    />
                )}
                {permissions.includes("purchases") && (
                    <NavItem
                        href="/purchases"
                        icon={AddShoppingCartIcon}
                        label="Purchases"
                        open={open}
                        selected={isSelected("/purchases")}
                    />
                )}
                {permissions.includes("payments") && (
                    <NavItem
                        href="/payments/sales"
                        icon={PaymentsIcon}
                        label="Payments"
                        open={open}
                        selected={isSelected("/payments")}
                    />
                )}
                {permissions.includes("stores") && (
                    <NavItem
                        href="/stores"
                        icon={StoreIcon}
                        label="Stores"
                        open={open}
                        selected={isSelected("/stores")}
                    />
                )}
                {permissions.includes("employees") && (
                    <NavItem
                        href="/employees"
                        icon={BadgeIcon}
                        label="Employees"
                        open={open}
                        selected={isSelected("/employees")}
                    />
                )}
                {permissions.includes("payroll") && (
                    <NavItem
                        href="/payroll"
                        icon={ReceiptIcon}
                        label="Payroll"
                        open={open}
                        selected={isSelected("/payroll")}
                    />
                )}
                {permissions.includes("media") && (
                    <NavItem
                        href="/media"
                        icon={PermMediaIcon}
                        label="Media"
                        open={open}
                        selected={isSelected("/media")}
                    />
                )}
                {permissions.includes("settings") && (
                    <NavItem
                        href="/settings"
                        icon={SettingsIcon}
                        label="Settings"
                        open={open}
                        selected={isSelected("/settings")}
                    />
                )}
                <NavItem
                    href="/profile"
                    icon={ManageAccountsIcon}
                    label="Profile"
                    open={open}
                    selected={isSelected("/profile")}
                />
                {(user.user_role == "admin" || user.user_role == "super-admin") && (
                    <>
                        <ListItemButton onClick={handleCollapse}>
                            <ListItemIcon>
                                <PeopleIcon />
                            </ListItemIcon>
                            <ListItemText primary="User" />
                            {collapse ? <ExpandLess /> : <ExpandMore />}
                        </ListItemButton>
                        <Collapse in={collapse} timeout="auto" unmountOnExit>
                            <List component="div" disablePadding>
                                <NavItem
                                    href="/users"
                                    icon={null}
                                    label="All"
                                    open={open}
                                    selected={isSelected("/users")}
                                />
                                <NavItem
                                    href="/user/role"
                                    icon={null}
                                    label="User Role"
                                    open={open}
                                    selected={isSelected("/user/role")}
                                />
                                {user.user_role == "super-admin" && (
                                    <NavItem
                                        href="/audit-log"
                                        icon={null}
                                        label="Audit Log"
                                        open={open}
                                        selected={isSelected("/audit-log")}
                                    />
                                )}
                                {(user.user_role == "admin" || user.user_role == "super-admin") && (
                                    <NavItem
                                        href="/permission-requests"
                                        icon={null}
                                        label="Permission Requests"
                                        open={open}
                                        selected={isSelected("/permission-requests")}
                                    />
                                )}
                            </List>
                        </Collapse>
                    </>
                )}

                <NavItem
                    href={"/exit"}
                    icon={LogoutIcon}
                    label="Logout"
                    open={open}
                    onClick={(e) => {
                        e.preventDefault();
                        router.visit('/exit');
                    }}
                />
            </List>
        </>
    );

    return (
        <Box sx={{ display: "flex" }}>
            <CssBaseline />
            <AppBar
                position="fixed"
                sx={{
                    width: { sm: `calc(100% - ${drawerWidth}px)` },
                    ml: { sm: `${drawerWidth}px` },
                }}
            >
                <Toolbar>
                    <IconButton
                        color="inherit"
                        aria-label="open drawer"
                        edge="start"
                        onClick={handleDrawerToggle}
                        sx={{ mr: 2, display: { sm: "none" } }}
                    >
                        <MenuIcon fontSize="large" />
                    </IconButton>
                    <Grid
                        container
                        spacing={2}
                        alignItems={{ sm: "center", xs: "start" }}
                        justifyContent={"space-between"}
                        width={"100%"}
                        display={"flex"}
                        flexDirection={{ xs: "column", sm: "row" }}
                    >
                        <Typography
                            variant="h5"
                            noWrap
                            component="div"
                            sx={{
                                textTransform: "capitalize",
                                fontSize: { xs: "1rem", sm: "1.5rem" },
                            }}
                        >
                            {shop_name} | {pageLabel}
                        </Typography>
                        <Tooltip title="Logout" arrow>
                            <IconButton
                                color="white"
                                size="large"
                                onClick={(e) =>
                                    router.visit('/exit')
                                }
                                sx={{ display: { xs: 'none', sm: 'block' } }}
                            >
                                <LogoutIcon
                                    fontSize="large"
                                    sx={{ color: 'white' }}
                                />
                            </IconButton>
                        </Tooltip>
                    </Grid>
                </Toolbar>
            </AppBar>

            <Box
                component="nav"
                sx={{ width: { sm: drawerWidth }, flexShrink: { sm: 0 } }}
            >
                <Drawer
                    variant="temporary"
                    open={mobileOpen}
                    onTransitionEnd={handleDrawerTransitionEnd}
                    onClose={handleDrawerClose}
                    ModalProps={{
                        keepMounted: true, // Better open performance on mobile.
                    }}
                    sx={{
                        display: { xs: "block", sm: "none" },
                        "& .MuiDrawer-paper": {
                            boxSizing: "border-box",
                            width: drawerWidth,
                        },
                    }}
                >
                    {drawer}
                </Drawer>
                <Drawer
                    variant="permanent"
                    sx={{
                        display: { xs: "none", sm: "block" },
                        "& .MuiDrawer-paper": {
                            boxSizing: "border-box",
                            width: drawerWidth,
                        },
                    }}
                    open
                    classes={{
                        paper: "scrollParent", // Adds class to the child div
                    }}
                >
                    {drawer}
                </Drawer>
            </Box>
            <Box
                component="main"
                sx={{
                    flexGrow: 1,
                    p: 2,
                    width: { sm: `calc(100% - ${drawerWidth}px)` },
                }}
            >
                <Toolbar />
                <Ticker message={(() => {
                    try {
                        const misc = JSON.parse(settings.misc_settings || '{}');
                        return misc.ticker_message || '';
                    } catch {
                        return '';
                    }
                })()} />
                {showBackButton && (
                    <Box sx={{ mb: 2, display: 'flex', alignItems: 'center', gap: 1 }}>
                        <Button
                            variant="outlined"
                            startIcon={<ArrowBackIcon />}
                            onClick={() => window.history.back()}
                            size="small"
                        >
                            Back
                        </Button>
                        <Breadcrumbs
                            separator={<NavigateNextIcon fontSize="small" />}
                            aria-label="breadcrumb"
                        >
                            {breadcrumbs.map((crumb, index) => (
                                crumb.isLast ? (
                                    <Typography key={index} color="text.primary" sx={{ fontSize: '0.875rem', textTransform: 'capitalize' }}>
                                        {crumb.name}
                                    </Typography>
                                ) : (
                                    <Link
                                        key={index}
                                        href={crumb.href}
                                        style={{ color: 'inherit', textDecoration: 'none' }}
                                    >
                                        <Typography color="text.primary" sx={{ fontSize: '0.875rem', textTransform: 'capitalize', '&:hover': { textDecoration: 'underline' } }}>
                                            {crumb.name}
                                        </Typography>
                                    </Link>
                                )
                            ))}
                        </Breadcrumbs>
                    </Box>
                )}
                {header && (
                    <Box sx={{ mb: 2 }}>
                        {header}
                    </Box>
                )}
                {children}
            </Box>
        </Box>
    );
}

export default AuthenticatedLayout;
