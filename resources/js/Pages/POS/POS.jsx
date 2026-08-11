import React, { useState, useEffect } from "react";
import { Head, Link, router } from "@inertiajs/react";
import {
    AppBar,
    Box,
    CssBaseline,
    Divider,
    Drawer,
    IconButton,
    Toolbar,
    Typography,
    Grid,
} from "@mui/material";
import { styled } from "@mui/material/styles";
import ChevronLeftIcon from "@mui/icons-material/ChevronLeft";
import ArrowBackIcon from "@mui/icons-material/ArrowBack";
import HomeIcon from "@mui/icons-material/Home";
import RefreshIcon from "@mui/icons-material/Refresh";
import { Button } from "@mui/material";
import axios from "axios";

import ProductItem from "./Partial/ProductItem";
import CartItems from "./Partial/CartItem";
import CartSummary from "./Partial/CartSummary";
import CartFooter from "./Partial/CartFooter";
import SearchBox from "./Partial/SearchBox";
import CartIcon from "./Partial/CartIcon";

import { SalesProvider } from "@/Context/SalesContext";
import CartItemsTop from "./Partial/CartItemsTop";
import POSBottomBar from "./Partial/POSBottomBar";
import SaleTemplateItem from "./SaleTemplate/SaleTemplateItems";
import CollectionItem from "./Partial/CollectionItem";
import Swal from "sweetalert2";

const drawerWidth = 530;

const DrawerHeader = styled("div")(({ theme }) => ({
    display: "flex",
    alignItems: "center",
    padding: theme.spacing(0, 1),
    // necessary for content to be below app bar
    ...theme.mixins.toolbar,
    justifyContent: "flex-end",
}));

const DrawerFooter = styled("div")(({ theme }) => ({
    display: "flex",
    flexDirection: "column",
    alignItems: "center",
    padding: 0,
    zIndex: "999",
}));

function POS({ products, customers, return_sale, categories, edit_sale, sale_data, default_charges, all_collections, settings }) {
    const cartType = edit_sale ? 'sale_edit_cart' : (return_sale ? 'sales_return_cart' : 'sales_cart');
    const [mobileOpen, setMobileOpen] = useState(false);
    const [isClosing, setIsClosing] = useState(false);
    const [dataProducts, setDataProducts] = useState(products);
    const [templates, setTemplates] = useState([]);
    const [viewMode, setViewMode] = useState('products');
    const [selectedCollection, setSelectedCollection] = useState(null);
    const [tabValue, setTabValue] = useState(0);

    const shortcutMap = (() => {
        try {
            const parsed = JSON.parse(settings.keyboard_shortcuts || '[]');
            const map = {};
            parsed.forEach((s) => {
                if (s.key && s.action) map[s.key.toLowerCase()] = s.action;
            });
            return map;
        } catch {
            return {};
        }
    })();

    const handleShortcut = (event) => {
        if (event.target.tagName === 'INPUT' || event.target.tagName === 'TEXTAREA' || event.target.isContentEditable) {
            return;
        }
        const key = (event.key.length === 1 ? event.key.toLowerCase() : event.key).toLowerCase();
        const combo = event.ctrlKey ? 'ctrl+' + key : event.altKey ? 'alt+' + key : event.shiftKey ? 'shift+' + key : key;
        const action = shortcutMap[combo] || shortcutMap[key];

        switch (action) {
            case 'apply_discount':
                event.preventDefault();
                break;
            case 'hold_sale':
                event.preventDefault();
                break;
            case 'quick_payment':
                event.preventDefault();
                break;
            case 'search_product':
                event.preventDefault();
                const searchInput = document.querySelector('input[aria-label="Product search"]') || document.querySelector('input[placeholder*="search" i]');
                if (searchInput) searchInput.focus();
                break;
            case 'new_customer':
                event.preventDefault();
                break;
            case 'checkout':
                event.preventDefault();
                break;
            case 'complete_sale':
                event.preventDefault();
                break;
            case 'clear_cart':
                event.preventDefault();
                break;
            case 'print_receipt':
                event.preventDefault();
                break;
            default:
                break;
        }
    };

    useEffect(() => {
        window.addEventListener('keydown', handleShortcut);
        return () => window.removeEventListener('keydown', handleShortcut);
    }, [shortcutMap]);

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

    useEffect(() => {
        if (cartType === "sales_return_cart") {
            localStorage.setItem('sales_return_cart', JSON.stringify([]));
        }

        if (cartType === "sale_edit_cart") {
            localStorage.setItem('sale_edit_cart', JSON.stringify([]));
        }
    }, [cartType])

    useEffect(() => {
        if (edit_sale && !sale_data.cart_snapshot) {
            Swal.fire({
                title: 'Only recent sales can be edited',
                text: 'Please select a recent sale to edit',
                icon: 'error',
                confirmButtonText: 'Go to Sales',
                showCancelButton: false,
                showCloseButton: false,
                allowOutsideClick: false
            }).then(() => {
                router.get("/sales")
            })
        }
    })


    const handleCollectionClick = async (collection) => {
        try {
            // Use the generic collection_id filter which works for all types (category, tag, brand)
            // via the collection_product pivot table
            const payload = { collection_id: collection.id };

            const response = await axios.post(`/pos/filter`, payload);
            setDataProducts(response.data);
            setTemplates([]);
            setSelectedCollection(collection);
            setViewMode('products');
        } catch (error) {
            // Error fetching products for collection
        }
    };

    const handleBackToCollections = () => {
        // If we are in Featured tab (0), "Back" means clearing selection to show all collections again
        // If we were in "Collections" view mode (legacy), it switches back
        // But with new design, we just clear selection
        setSelectedCollection(null);

        // If we are in Featured tab, we reload featured products? 
        // Or we just clear the filter? 
        // When we clicked a collection, we fetched filtered products.
        // To go back, if we are in Tab 0, we should probably restore Featured products.
        // But we don't have them cached easily unless we reload or keep them.
        // For simplicity, if we are in Tab 0, we can trigger a reload of featured items 
        // or just rely on the fact that we render collections below.

        // Actually, if we are in Tab 0, we want to see Featured Items + Collections.
        // So we need to reset dataProducts to Featured Items.
        // We can pass a callback to POSBottomBar to reset? Or just reload here.
        // Since we lifted state, maybe we can just reset here if we had the fetch logic.
        // But fetch logic is in POSBottomBar. 
        // Let's just clear selection for now, but we need to restore products.
        // A simple way is to reload the page or re-fetch featured.

        if (tabValue === 0) {
            // We need to restore featured products. 
            // Since we don't have the fetch logic here, we might need to rely on the user clicking "Featured" tab again?
            // Or better, we can just reload the window location to reset? No that's slow.
            // Let's use the initial `products` prop if it hasn't changed?
            setDataProducts(products);
        }

        setViewMode('products');
    };

    const handleViewModeChange = (mode) => {
        setViewMode(mode);
        // If switching view mode via bottom bar (tabs), clear selected collection
        if (mode === 'products' || mode === 'collections') {
            setSelectedCollection(null);
        }
    };

    const drawer = (
        <>
            <Box
                component="form"
                action="/pos"
                method="post"
                sx={{
                    display: 'flex',
                    flexDirection: 'column',
                    height: '100%',
                    p: 2,
                    pb: 0
                }}
            >
                {/* Top Group: CartItemsTop + Items + Summary */}
                <Box
                    sx={{
                        display: 'flex',
                        flexDirection: 'column',
                        flex: 1,
                        minHeight: 0
                    }}
                >
                    <Box sx={{ display: { xs: 'none', sm: 'block' } }}>
                        <CartItemsTop customers={customers} />
                    </Box>
                    <Divider />
                    <Box sx={{ flex: 1, overflow: 'hidden', display: 'flex', flexDirection: 'column', minHeight: 0 }}>
                        <Box sx={{ flex: 1, overflow: 'auto', pr: 1, minHeight: 0 }}>
                            <CartItems />
                        </Box>
                        <Box sx={{ flexShrink: 0 }}>
                            <CartSummary />
                        </Box>
                    </Box>
                </Box>

                {/* Bottom Group: Footer Buttons */}
                <DrawerFooter sx={{ flexShrink: 0, mt: 2 }}>
                    {/* Cart footer - Buttons */}
                    <CartFooter />
                </DrawerFooter>
            </Box>
        </>
    );

    return (
        <SalesProvider cartType={cartType} defaultCharges={default_charges}>
            <Head title="Point of Sale" />
            <Box sx={{ display: "flex" }}>
                <CssBaseline />
                <AppBar
                    position="fixed"
                    sx={{
                        width: { sm: `calc(100% - ${drawerWidth}px)` },
                        mr: { sm: `${drawerWidth}px` },
                    }}
                >
                    <Toolbar sx={{ paddingY: "10px" }}>
                        <IconButton
                            color="inherit"
                            aria-label="open drawer"
                            edge="start"
                            onClick={handleDrawerToggle}
                            sx={{ mr: 0, display: { sm: "none" } }}
                        >
                            <CartIcon></CartIcon>
                        </IconButton>
                        <Box sx={{ display: { xs: "none", sm: "flex" } }}>
                            <Typography variant="h4" noWrap component="div">
                                POS
                            </Typography>
                        </Box>
                        {/* Product Search Box  */}

                        <SearchBox></SearchBox>

                        <IconButton
                            color="inherit"
                            aria-label="refresh point of sale"
                            title="Refresh point of sale"
                            onClick={() => router.reload({ preserveScroll: true, preserveState: false })}
                            sx={{ p: "10px" }}
                            type="button"
                        >
                            <RefreshIcon />
                        </IconButton>

                        <Link href="/dashboard">
                            <IconButton
                                color="inherit"
                                sx={{
                                    ml: 0,
                                    p: "10px",
                                    color: "default", // Unchecked color
                                    "& .MuiSvgIcon-root": {
                                        fontSize: 30, // Customize icon size
                                    },
                                }}
                                type="button"
                            >
                                <HomeIcon />
                            </IconButton>
                        </Link>

                    </Toolbar>
                </AppBar>
                <Box
                    component="main"
                    sx={{
                        flexGrow: 1,
                        p: 3,
                        width: { sm: `calc(100% - ${drawerWidth}px)` },
                    }}
                >
                    <Toolbar />

                    {/* Product items area  */}
                    <Grid container spacing={1} sx={{ mb: 8 }}>
                        <SaleTemplateItem templates={templates} setTemplates={setTemplates} />

                        {/* Back to Collections Button */}
                        {viewMode === 'products' && selectedCollection && (
                            <Grid size={12} sx={{ mb: 1, display: 'flex', alignItems: 'center' }}>
                                <Button
                                    startIcon={<ArrowBackIcon />}
                                    onClick={handleBackToCollections}
                                    variant="outlined"
                                    size="small"
                                >
                                    Back to Collections
                                </Button>
                                <Typography variant="subtitle1" component="span" sx={{ ml: 2, fontWeight: 'bold' }}>
                                    {selectedCollection.name}
                                </Typography>
                            </Grid>
                        )}

                        {viewMode === 'products' && (
                            dataProducts?.map((product) => (
                                <Grid
                                    key={product.id + product.batch_number}
                                    size={{ xs: 6, sm: 6, md: 2 }}
                                    sx={{ cursor: "pointer", }}
                                >
                                    <ProductItem product={product}></ProductItem>
                                </Grid>
                            ))
                        )}

                        {/* Collections Grid - Displayed below featured items (Tab 0) when no specific collection is selected */}
                        {tabValue === 0 && !selectedCollection && (
                            <>
                                <Grid size={12} sx={{ mt: 4, mb: 2 }}>
                                    <Divider textAlign="left">
                                        <Typography variant="h6" color="text.secondary">
                                            Collections
                                        </Typography>
                                    </Divider>
                                </Grid>
                                {all_collections?.map((collection) => (
                                    <Grid
                                        key={collection.id}
                                        size={{ xs: 6, sm: 4, md: 3, lg: 2 }}
                                        sx={{ p: 1 }}
                                    >
                                        <CollectionItem
                                            collection={collection}
                                            onClick={handleCollectionClick}
                                        />
                                    </Grid>
                                ))}
                            </>
                        )}

                        {/* Featured and categories */}
                        {!return_sale && (
                            <POSBottomBar
                                drawerWidth={drawerWidth}
                                categories={categories}
                                setProducts={setDataProducts}
                                setTemplates={setTemplates}
                                onViewModeChange={handleViewModeChange}
                                tabValue={tabValue}
                                onTabChange={setTabValue}
                            />
                        )}
                    </Grid>
                </Box>
                <Box
                    component="nav"
                    sx={{ width: { sm: drawerWidth }, flexShrink: { sm: 0 } }}
                >
                    {/* Mobile Drawer */}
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
                                width: "100%",
                            },
                        }}
                        anchor="right"
                    >
                        <DrawerHeader>
                            <CartItemsTop customers={customers} />
                            <IconButton onClick={handleDrawerClose}>
                                <ChevronLeftIcon />
                            </IconButton>
                        </DrawerHeader>
                        {drawer}
                    </Drawer>

                    {/* Desktop drawer */}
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
                        anchor="right"
                    >
                        {drawer}
                    </Drawer>
                </Box>
            </Box>

        </SalesProvider>
    );
}

export default POS;
