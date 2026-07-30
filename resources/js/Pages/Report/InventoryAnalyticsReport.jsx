import * as React from "react";
import { useState } from "react";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head, Link, router } from "@inertiajs/react";
import Grid from "@mui/material/Grid";
import {
    Button,
    TextField,
    MenuItem,
    TableContainer,
    Paper,
    Table,
    TableHead,
    TableRow,
    TableCell,
    TableBody,
    Typography,
    Box,
    Chip,
    Card,
    CardContent,
    CardHeader,
} from "@mui/material";
import FindReplaceIcon from "@mui/icons-material/FindReplace";
import FileDownloadIcon from "@mui/icons-material/FileDownload";
import WarningAmberIcon from "@mui/icons-material/WarningAmber";
import Inventory2Icon from "@mui/icons-material/Inventory2";
import TrendingDownIcon from "@mui/icons-material/TrendingDown";
import dayjs from "dayjs";
import numeral from "numeral";
import { Bar, BarChart, CartesianGrid, XAxis, Legend, LineChart, Line, ResponsiveContainer, PieChart, Pie, Cell } from "recharts";
import { ChartContainer, ChartTooltip, ChartTooltipContent } from "@/Components/ui/chart";

const COLORS = ['#0088FE', '#00C49F', '#FFBB28', '#FF8042', '#8884D8', '#82CA9D'];

export default function InventoryAnalyticsReport({ stores, report }) {
    const [searchTerms, setSearchTerms] = useState({
        start_date: dayjs().startOf("month").format("YYYY-MM-DD"),
        end_date: dayjs().format("YYYY-MM-DD"),
        store: 'All',
    });

    const handleFieldChange = ({ target: { name, value } }) => {
        setSearchTerms({
            ...searchTerms,
            [name]: value,
        });
    };

    const refreshReport = (url) => {
        router.get(
            url,
            searchTerms,
            {
                preserveState: true,
                preserveScroll: true,
                only: ["report"],
                onSuccess: (response) => {
                    setReport(response.props.report);
                },
            }
        );
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            report_type: 'inventory',
            store: searchTerms.store,
            format: 'csv',
        });
        window.location.href = `/reports/export?${params.toString()}`;
    };

    const categoryData = report.category_breakdown?.map((c, i) => ({
        name: c.product_type || 'Other',
        value: c.total_value || 0,
        qty: c.total_qty || 0,
    })) || [];

    const movementData = report.movement_trend?.map(m => ({
        date: m.date,
        [m.transaction_type]: m.total || 0,
    })) || [];

    return (
        <AuthenticatedLayout>
            <Head title="Inventory Analytics" />
            <Grid container spacing={2} alignItems="center" sx={{ width: "100%", mt: "1rem" }} justifyContent={"center"}>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <TextField
                        label="Store"
                        name="store"
                        fullWidth
                        select
                        slotProps={{ inputLabel: { shrink: true } }}
                        value={searchTerms.store}
                        onChange={handleFieldChange}
                    >
                        <MenuItem value={'All'}>All</MenuItem>
                        {stores.map((store) => (
                            <MenuItem key={store.id} value={store.id}>
                                {store.name}
                            </MenuItem>
                        ))}
                    </TextField>
                </Grid>

                <Grid size={{ xs: 6, sm: 3, md: 2 }}>
                    <TextField
                        label="Start Date"
                        name="start_date"
                        fullWidth
                        type="date"
                        slotProps={{ inputLabel: { shrink: true } }}
                        value={searchTerms.start_date}
                        onChange={handleFieldChange}
                    />
                </Grid>

                <Grid size={{ xs: 6, sm: 3, md: 2 }}>
                    <TextField
                        label="End Date"
                        name="end_date"
                        fullWidth
                        type="date"
                        slotProps={{ inputLabel: { shrink: true } }}
                        value={searchTerms.end_date}
                        onChange={handleFieldChange}
                    />
                </Grid>

                <Grid size={{ xs: 12, sm: 2, md: 1 }}>
                    <Button
                        variant="contained"
                        onClick={() => refreshReport('/reports/inventory-analytics')}
                        sx={{ height: "100%" }}
                        size="large"
                        fullWidth
                    >
                        <FindReplaceIcon />
                    </Button>
                </Grid>

                <Grid size={{ xs: 12, sm: 2, md: 1 }}>
                    <Button
                        variant="outlined"
                        onClick={handleExport}
                        sx={{ height: "100%" }}
                        size="large"
                        fullWidth
                        startIcon={<FileDownloadIcon />}
                    >
                        CSV
                    </Button>
                </Grid>
            </Grid>

            <Grid container spacing={2} sx={{ mt: 2, display: 'flex', alignItems: 'stretch' }}>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Box display="flex" alignItems="center" gap={2}>
                                <Inventory2Icon sx={{ fontSize: 40, color: 'primary.main' }} />
                                <Box>
                                    <Typography variant="h4" fontWeight="bold">{numeral(report.total_valuation || 0).format('0,0.00')}</Typography>
                                    <Typography variant="body2" color="text.secondary">Total Stock Valuation</Typography>
                                </Box>
                            </Box>
                        </CardContent>
                    </Card>
                </Grid>

                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.total_products || 0).format('0,0')}</Typography>
                            <Typography variant="body2" color="text.secondary">Total Products</Typography>
                        </CardContent>
                    </Card>
                </Grid>

                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Link href={"/products?status=alert"} style={{ textDecoration: 'none' }}>
                        <Card>
                            <CardContent>
                                <Box display="flex" alignItems="center" gap={2}>
                                    <WarningAmberIcon sx={{ fontSize: 40, color: 'warning.main' }} />
                                    <Box>
                                        <Typography variant="h4" fontWeight="bold">{report.low_stock_count || 0}</Typography>
                                        <Typography variant="body2" color="text.secondary">Low Stock Items</Typography>
                                    </Box>
                                </Box>
                            </CardContent>
                        </Card>
                    </Link>
                </Grid>

                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Link href={"/products?status=out_of_stock"} style={{ textDecoration: 'none' }}>
                        <Card>
                            <CardContent>
                                <Box display="flex" alignItems="center" gap={2}>
                                    <TrendingDownIcon sx={{ fontSize: 40, color: 'error.main' }} />
                                    <Box>
                                        <Typography variant="h4" fontWeight="bold">{report.out_of_stock_count || 0}</Typography>
                                        <Typography variant="body2" color="text.secondary">Out of Stock</Typography>
                                    </Box>
                                </Box>
                            </CardContent>
                        </Card>
                    </Link>
                </Grid>
            </Grid>

            <Grid container width={'100%'} justifyContent={'center'} sx={{ mt: 4 }} spacing={2}>
                <Grid size={{ xs: 12, md: 6 }}>
                    <Card>
                        <CardHeader>
                            <Typography>Stock Value by Product Type</Typography>
                        </CardHeader>
                        <CardContent sx={{ minHeight: '350px', pt: 3 }}>
                            {categoryData.length > 0 ? (
                                <ChartContainer config={{ "Stock Value": { color: "var(--chart-1)" } }} className="h-[250px] w-full">
                                    <PieChart>
                                        <Pie
                                            data={categoryData}
                                            cx="50%"
                                            cy="50%"
                                            labelLine={false}
                                            label={({ name, percent }) => `${name}: ${(percent * 100).toFixed(0)}%`}
                                            outerRadius={80}
                                            fill="#8884d8"
                                            dataKey="value"
                                        >
                                            {categoryData.map((entry, index) => (
                                                <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                                            ))}
                                        </Pie>
                                        <ChartTooltip content={<ChartTooltipContent formatter={(value) => numeral(value).format('0,0.00')} />} />
                                    </PieChart>
                                </ChartContainer>
                            ) : (
                                <Typography variant="body2" color="text.secondary" sx={{ textAlign: 'center', py: 4 }}>No category data available</Typography>
                            )}
                        </CardContent>
                    </Card>
                </Grid>

                <Grid size={{ xs: 12, md: 6 }}>
                    <Card>
                        <CardHeader>
                            <Typography>Inventory Movement Trend</Typography>
                        </CardHeader>
                        <CardContent sx={{ minHeight: '350px', pt: 3 }}>
                            {movementData.length > 0 ? (
                                <ChartContainer config={{ "Purchases": { color: "#8884d8" }, "Sales": { color: "#82ca9d" }, "Adjustments": { color: "#ffc658" }, "Transfers": { color: "#ff7300" } }} className="h-[250px] w-full">
                                    <LineChart data={movementData} margin={{ top: 20 }}>
                                        <CartesianGrid strokeDasharray="3 3" />
                                        <XAxis dataKey="date" />
                                        <Legend />
                                        <Line type="monotone" dataKey="purchase" stroke="#8884d8" name="Purchases" />
                                        <Line type="monotone" dataKey="sale" stroke="#82ca9d" name="Sales" />
                                        <Line type="monotone" dataKey="adjustment" stroke="#ffc658" name="Adjustments" />
                                        <Line type="monotone" dataKey="transfer" stroke="#ff7300" name="Transfers" />
                                        <ChartTooltip content={<ChartTooltipContent formatter={(value) => numeral(value).format('0,0.00')} />} />
                                    </LineChart>
                                </ChartContainer>
                            ) : (
                                <Typography variant="body2" color="text.secondary" sx={{ textAlign: 'center', py: 4 }}>No movement data available for selected period</Typography>
                            )}
                        </CardContent>
                    </Card>
                </Grid>
            </Grid>

            <Grid container width={'100%'} justifyContent={'center'} sx={{ mt: 4 }} spacing={2}>
                <Grid size={{ xs: 12, md: 6 }}>
                    <Card>
                        <CardHeader>
                            <Typography>Low Stock Alert</Typography>
                        </CardHeader>
                        <CardContent>
                            <TableContainer>
                                <Table size="small">
                                    <TableHead>
                                        <TableRow>
                                            <TableCell>Product</TableCell>
                                            <TableCell align="right">Current Qty</TableCell>
                                            <TableCell align="right">Alert Level</TableCell>
                                            <TableCell align="right">Cost</TableCell>
                                            <TableCell align="right">Price</TableCell>
                                        </TableRow>
                                    </TableHead>
                                    <TableBody>
                                        {report.low_stock?.map((item, idx) => (
                                            <TableRow key={idx}>
                                                <TableCell>{item.name}</TableCell>
                                                <TableCell align="right">
                                                    <Chip label={item.quantity} size="small" color={item.quantity <= 0 ? 'error' : 'warning'} />
                                                </TableCell>
                                                <TableCell align="right">{item.alert_quantity}</TableCell>
                                                <TableCell align="right">{numeral(item.cost).format('0,0.00')}</TableCell>
                                                <TableCell align="right">{numeral(item.price).format('0,0.00')}</TableCell>
                                            </TableRow>
                                        ))}
                                        {(!report.low_stock || report.low_stock.length === 0) && (
                                            <TableRow>
                                                <TableCell colSpan={5} align="center">No low stock items</TableCell>
                                            </TableRow>
                                        )}
                                    </TableBody>
                                </Table>
                            </TableContainer>
                        </CardContent>
                    </Card>
                </Grid>

                <Grid size={{ xs: 12, md: 6 }}>
                    <Card>
                        <CardHeader>
                            <Typography>Out of Stock</Typography>
                        </CardHeader>
                        <CardContent>
                            <TableContainer>
                                <Table size="small">
                                    <TableHead>
                                        <TableRow>
                                            <TableCell>Product</TableCell>
                                            <TableCell align="right">Quantity</TableCell>
                                        </TableRow>
                                    </TableHead>
                                    <TableBody>
                                        {report.out_of_stock?.map((item, idx) => (
                                            <TableRow key={idx}>
                                                <TableCell>{item.name}</TableCell>
                                                <TableCell align="right">
                                                    <Chip label={item.quantity} size="small" color="error" />
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                        {(!report.out_of_stock || report.out_of_stock.length === 0) && (
                                            <TableRow>
                                                <TableCell colSpan={2} align="center">No out-of-stock items</TableCell>
                                            </TableRow>
                                        )}
                                    </TableBody>
                                </Table>
                            </TableContainer>
                        </CardContent>
                    </Card>
                </Grid>
            </Grid>
        </AuthenticatedLayout>
    );
}
