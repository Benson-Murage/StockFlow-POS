import React, { useState, useContext, useRef, useEffect, useCallback } from "react";
import {
    Box,
    Divider,
    IconButton,
    TextField,
    Autocomplete,
} from "@mui/material";
import { usePage } from "@inertiajs/react";
import SearchIcon from "@mui/icons-material/Search";
import axios from "axios";
import _ from "lodash";

import { useSales as useCart } from "@/Context/SalesContext";
import { SharedContext } from "@/Context/SharedContext";
import { useCurrencyFormatter } from '@/lib/currencyFormatter';
import QuickCreateProductDialog from "@/Components/QuickCreateProductDialog";

export default function SearchBox() {
    const return_sale = usePage().props.return_sale;
    const miscSettings = usePage().props.misc_settings || {};
    const scanModeEnabled = (miscSettings.scan_mode ?? 'off') === 'on';
    const { setCartItemModalOpen, setSelectedCartItem } = useContext(SharedContext);

    const { addToCart, cartState } = useCart();
    const formatCurrency = useCurrencyFormatter();
    const [loading, setLoading] = useState(false);
    const [search_query, setQuery] = useState("");
    const [options, setOptions] = useState([]);
    const [inputValue, setInputValue] = useState("");
    const searchRef = useRef(null);

    // Quick-create-by-barcode state
    const [quickCreateOpen, setQuickCreateOpen] = useState(false);
    const [quickCreateBarcode, setQuickCreateBarcode] = useState("");

    const fetchProducts = (search_query, immediate = false) => {
        // For barcode scanners: allow search with 1+ characters (barcodes can be short)
        // For manual typing: require 3+ characters to reduce API calls
        const minLength = immediate ? 1 : 3;
        
        if (search_query && search_query.trim().length >= minLength) {
            setLoading(true);
            axios
                .get(`/products/search`, {
                    params: { search_query: search_query.trim() },
                }) // Send both parameters
                .then((response) => {
                    setOptions(response.data.products); // Set options with response products
                    setLoading(false);

                    if (scanModeEnabled && response.data.products.length === 1) {
                        // Auto-add on single match in scan mode
                        const product = response.data.products[0];
                        if (product.discount_percentage && Number(product.discount_percentage) !== 0) {
                            product.discount = (product.price * product.discount_percentage) / 100;
                        }

                        const needsConfiguration = ['reload', 'custom'].includes(product.product_type);

                        if (needsConfiguration) {
                            // Reload/custom items still need the modal (e.g. account number)
                            product.quantity = 1;
                            product.cart_index = cartState.length;
                            setSelectedCartItem(product);
                            setCartItemModalOpen(true);
                        } else {
                            // Normal product: add to cart. addToCart() already increments an
                            // existing matching line, so scanning the same barcode twice increments.
                            // No modal is opened and focus stays in the scanner field for the next scan.
                            product.quantity = 1;
                            addToCart(product, 1);
                            setSelectedCartItem(product);
                            if (searchRef.current) {
                                searchRef.current.focus();
                            }
                        }

                        setQuery('');
                        setInputValue('');
                        setOptions([]);
                        return;
                    }

                    if (response.data.products.length === 1 && !scanModeEnabled) {
                        const product = response.data.products;
                        if (product[0].discount_percentage && Number(product[0].discount_percentage) !== 0) {
                            const discount = (product[0].price * product[0].discount_percentage) / 100;
                            product[0].discount = discount;
                        }

                        const existingProductIndex = _.findIndex(cartState, (item) =>
                            item.id === product.id &&
                            item.batch_number === product.batch_number &&
                            !['custom', 'reload'].includes(item.product_type)
                        );
                        if (existingProductIndex !== -1) {
                            product[0].quantity = cartState[existingProductIndex].quantity
                        }
                        else {
                            product[0].quantity = 1;
                            addToCart(product[0])
                        }

                        // This one enables the same item added multiple times and also ensure only the reload product is added, by this, we can get the last added item of reload product so we can modify the cart item. becuase we are using cartindex as an id to update cart item
                        if (product[0].product_type === "reload") {
                            const lastAddedIndex = cartState.length > 0 ? cartState.length : 0;
                            product[0].cart_index = lastAddedIndex;
                        }
                        setSelectedCartItem(product[0])
                        setCartItemModalOpen(true)
                    }

                    // No match found on an explicit scan/search -> offer quick create.
                    // Only triggered on immediate lookups (barcode scan or Enter) to avoid
                    // popping the dialog while the user is still typing.
                    if (immediate && response.data.products.length === 0) {
                        setQuickCreateBarcode(search_query.trim());
                        setQuickCreateOpen(true);
                        setQuery('');
                        setInputValue('');
                        setOptions([]);
                    }
                })
                .catch((error) => {
                    console.error(error); // Log any errors
                    setLoading(false);
                });
        }
    };

    // Shorter debounce for barcode scanners (they send characters very quickly)
    const debouncedFetchProducts = useCallback(
        _.debounce((search_query) => {
            fetchProducts(search_query, false);
        }, scanModeEnabled ? 150 : 300), // Faster debounce in scan mode
        [scanModeEnabled]
    );

    const shouldBypassScanFocus = useCallback((target) => {
        if (!target) return false;
        return Boolean(target.closest('[data-scan-focus-lock="true"]'));
    }, []);

    useEffect(() => {
        if (searchRef.current) {
            searchRef.current.focus();
        }
        const keepFocus = (e) => {
            if (!scanModeEnabled) return;
            if (shouldBypassScanFocus(e.target)) return;
            // Don't steal focus if user is typing in the search box itself
            if (e.target === searchRef.current || e.target.closest('#searchBox')) return;
            if (searchRef.current) {
                searchRef.current.focus();
            }
        };
        document.addEventListener('keydown', keepFocus, true);
        return () => {
            document.removeEventListener('keydown', keepFocus, true);
            debouncedFetchProducts.cancel(); // Cleanup: Cancel pending debounced calls
        };
    }, [debouncedFetchProducts, scanModeEnabled, shouldBypassScanFocus]);

    const onSearchInputChange = (e) => {
        const input = e.target.value;
        setQuery(input); // Update query state immediately for responsive UI
        debouncedFetchProducts(input); // Call the debounced fetch logic
    };

    // Handle Enter key for barcode scanners (they send Enter after scanning)
    const handleKeyDown = (e) => {
        if (e.key === 'Enter') {
            const currentValue = e.target.value || inputValue;
            if (currentValue && currentValue.trim().length > 0) {
                e.preventDefault();
                // Cancel any pending debounced calls and search immediately
                debouncedFetchProducts.cancel();
                fetchProducts(currentValue.trim(), true);
            }
        }
    };

    const detectKyDown = (e) => {
        if (e.key === "ArrowUp") {
            e.preventDefault();
            const searchBox = document.getElementById('searchBox');
            if (searchBox) {
                searchBox.focus();
                searchBox.select();
            }
        }
    }

    const handleQuickCreated = (product) => {
        if (!product) return;
        // Newly created products have no discount; add straight to the cart.
        product.quantity = 1;
        addToCart(product, 1);
        setSelectedCartItem(product);
        // Return focus to the scanner for the next scan.
        if (searchRef.current) {
            searchRef.current.focus();
        }
    };

    return (
        <>
            <Box
                elevation={0}
                sx={{
                    p: "2px 2px",
                    ml: { sm: "2rem", xs: '0.5rem' },
                    display: "flex",
                    alignItems: "center",
                    width: "100%",
                    height: "55px",
                    backgroundColor: "white",
                    borderRadius: "5px",
                }}
            >
                <Autocomplete
                    id="searchBox"
                    disabled={return_sale}
                    fullWidth
                    disableCloseOnSelect
                    freeSolo
                    options={options}
                    inputValue={inputValue}
                    handleHomeEndKeys

                    onInputChange={(event, value) => {
                        setInputValue(value);
                    }}
                    // getOptionLabel={(option) => option.name || ''}
                    getOptionLabel={(option) =>
                        typeof option === "string"
                            ? option
                            : `${option.name} | ${option.barcode} ${option.sku ? `| ${option.sku}` : ""} | ${option.batch_number} | ${formatCurrency(option.price)}`
                    }
                    getOptionKey={(option) => option.id + option.batch_id}
                    onChange={(event, product) => {
                        if (
                            product &&
                            typeof product === "object" &&
                            product.id
                        ) {
                            addToCart(product); // Add product to cart
                            product.quantity = 1

                            // This one enables the same item added multiple times and also ensure only the reload product is added, by this, we can get the last added item of reload product so we can modify the cart item. becuase we are using cartindex as an id to update cart item
                            if (product.product_type === "reload") {
                                const lastAddedIndex = cartState.length > 0 ? cartState.length : 0;
                                product.cart_index = lastAddedIndex;
                            }

                            setSelectedCartItem(product)
                            setCartItemModalOpen(true)
                        }
                    }}
                    renderInput={(params) => (
                        <TextField
                            {...params}
                            inputRef={searchRef}
                            fullWidth
                            placeholder="Search product... Use Arrow up key to focus ⬆️"
                            id="searchBox"
                            onChange={
                                onSearchInputChange
                            }
                            onKeyDown={handleKeyDown}
                            onFocus={(event) => {
                                event.target.select();
                            }}
                            sx={{
                                "& .MuiOutlinedInput-root": {
                                    "& fieldset": {
                                        border: "none", // Remove the border
                                    },
                                    "&:hover fieldset": {
                                        border: "none", // Remove border on hover
                                    },
                                    "&.Mui-focused fieldset": {
                                        border: "none", // Remove border when focused
                                    },
                                },
                            }}
                        />
                    )}
                />

                <Divider sx={{ height: 28, m: 0.5 }} orientation="vertical" />
                <IconButton
                    type="button"
                    sx={{ p: "10px" }}
                    aria-label="search"
                >
                    <SearchIcon />
                </IconButton>

            </Box>

            <QuickCreateProductDialog
                open={quickCreateOpen}
                onClose={() => setQuickCreateOpen(false)}
                barcode={quickCreateBarcode}
                endpoint="/pos/quick-create-product"
                onSuccess={handleQuickCreated}
            />
        </>
    );
}
