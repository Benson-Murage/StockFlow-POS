import * as React from "react";
import { useState } from "react";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head, router } from "@inertiajs/react";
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
import AccountBalanceWalletIcon from "@mui/icons-material/AccountBalanceWallet";
import dayjs from "dayjs";
import numeral from "numeral";
import { Bar, BarChart, CartesianGrid, XAxis, Legend, ResponsiveContainer, LineChart, Line } from "recharts";
import { ChartContainer, ChartTooltip, ChartTooltipContent } from "@/Components/ui/chart";

export default function ExpenseAnalyticsReport({ stores, report }) {
    const [searchTerms, setSearchTerms] = useState({
        start_date: dayjs().startOf("month").format("YYYY-MM-DD"),
        end_date: dayjs().format("YYYY-MM-DD"),
        store: 'All',
    });

    const handleFieldChange = ({ target: { name, value } }) => {
        setSearchTerms({ ...searchTerms, [name]: value });
    };

    const refreshReport = () => {
        router.get('/reports/expense-analytics', searchTerms, {
            preserveState: true,
            preserveScroll: true,
            only: ["report"],
        });
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            report_type: 'expense_analytics',
            start_date: searchTerms.start_date,
            end_date: searchTerms.end_date,
            store: searchTerms.store,
            format: 'csv',
        });
        window.location.href = `/reports/export?${params.toString()}`;
    };

    const categoryData = report.by_category?.map(c => ({
        name: c.category || 'Other',
        value: c.total,
        count: c.count,
    })) || [];

    const trendData = report.trend?.reduce((acc, item) => {
        const existing = acc.find(a => a.date === item.date);
        if (existing) {
            existing[item.source || 'Other'] = item.total;
        } else {
            acc.push({ date: item.date, [item.source || 'Other']: item.total });
        }
        return acc;
        }, []) || [];

    return (
        <AuthenticatedLayout>
            <Head title="Expense Analytics" />
            <Grid container spacing={2} alignItems="center" sx={{ width: "100%", mt: "1rem" }} justifyContent={"center"}>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <TextField label="Store" name="store" fullWidth select slotProps={{ inputLabel: { shrink: true } }} value={searchTerms.store} onChange={handleFieldChange}>
                        <MenuItem value={'All'}>All</MenuItem>
                        {stores.map((store) => <MenuItem key={store.id} value={store.id}>{store.name}</MenuItem>)}
                    </TextField>
                </Grid>
                <Grid size={{ xs: 6, sm: 3, md: 2 }}>
                    <TextField label="Start Date" name="start_date" fullWidth type="date" slotProps={{ inputLabel: { shrink: true } }} value={searchTerms.start_date} onChange={handleFieldChange} />
                </Grid>
                <Grid size={{ xs: 6, sm: 3, md: 2 }}>
                    <TextField label="End Date" name="end_date" fullWidth type="date" slotProps={{ inputLabel: { shrink: true } }} value={searchTerms.end_date} onChange={handleFieldChange} />
                </Grid>
                <Grid size={{ xs: 6, sm: 2, md: 1 }}>
                    <Button variant="contained" onClick={refreshReport} sx={{ height: "100%" }} size="large" fullWidth><FindReplaceIcon /></Button>
                </Grid>
                <Grid size={{ xs: 6, sm: 2, md: 1 }}>
                    <Button variant="outlined" onClick={handleExport} sx={{ height: "100%" }} size="large" fullWidth startIcon={<FileDownloadIcon />}>CSV</Button>
                </Grid>
            </Grid>

            <Grid container spacing={2} sx={{ mt: 2, display: 'flex', alignItems: 'stretch' }}>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold" sx={{ color: 'error.main' }}>{numeral(report.total_expenses || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Total Expenses</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.expense_count || 0).format('0,0')}</Typography>
                            <Typography variant="body2" color="text.secondary">Transactions</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.avg_expense || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Average Expense</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{report.by_category?.length || 0}</Typography>
                            <Typography variant="body2" color="text.secondary">Categories</Typography>
                        </CardContent>
                    </Card>
                </Grid>
            </Grid>

            <Grid container spacing={2} sx={{ mt: 4 }}>
                <Grid size={{ xs: 12, md: 6 }}>
                    <Card>
                        <CardHeader><Typography>Expenses by Category</Typography></CardHeader>
                        <CardContent>
                            <TableContainer>
                                <Table>
                                    <TableHead>
                                        <TableRow>
                                            <TableCell>Category</TableCell>
                                            <TableCell align="right">Total</TableCell>
                                            <TableCell align="right">Count</TableCell>
                                            <TableCell align="right">Average</TableCell>
                                        </TableRow>
                                    </TableHead>
                                    <TableBody>
                                        {report.by_category?.map((cat, idx) => (
                                            <TableRow key={idx}>
                                                <TableCell>
                                                    <Chip label={cat.category || 'Other'} size="small" variant="outlined" />
                                                </TableCell>
                                                <TableCell align="right">{numeral(cat.total).format('0,0.00')}</TableCell>
                                                <TableCell align="right">{cat.count}</TableCell>
                                                <TableCell align="right">{numeral(cat.avg).format('0,0.00')}</TableCell>
                                            </TableRow>
                                        ))}
                                        {(!report.by_category || report.by_category.length === 0) && (
                                            <TableRow><TableCell colSpan={4} align="center">No data available</TableCell></TableRow>
                                        )}
                                    </TableBody>
                                </Table>
                            </TableContainer>
                        </CardContent>
                    </Card>
                </Grid>

                <Grid size={{ xs: 12, md: 6 }}>
                    <Card>
                        <CardHeader><Typography>Top Expenses</Typography></CardHeader>
                        <CardContent>
                            <TableContainer>
                                <Table>
                                    <TableHead>
                                        <TableRow>
                                            <TableCell>Date</TableCell>
                                            <TableCell>Category</TableCell>
                                            <TableCell align="right">Amount</TableCell>
                                            <TableCell>Note</TableCell>
                                        </TableRow>
                                    </TableHead>
                                    <TableBody>
                                        {report.top_expenses?.map((exp, idx) => (
                                            <TableRow key={idx}>
                                                <TableCell>{exp.date}</TableCell>
                                                <TableCell><Chip label={exp.category} size="small" variant="outlined" /></TableCell>
                                                <TableCell align="right" sx={{ color: 'error.main' }}>{numeral(exp.amount).format('0,0.00')}</TableCell>
                                                <TableCell>{exp.note || '-'}</TableCell>
                                            </TableRow>
                                        ))}
                                        {(!report.top_expenses || report.top_expenses.length === 0) && (
                                            <TableRow><TableCell colSpan={4} align="center">No data available</TableCell></TableRow>
                                        )}
                                    </TableBody>
                                </Table>
                            </TableContainer>
                        </CardContent>
                    </Card>
                </Grid>
            </Grid>

            <Box sx={{ mt: 4 }}>
                <Card>
                    <CardHeader><Typography>Expense Trend</Typography></CardHeader>
                    <CardContent sx={{ minHeight: '350px', pt: 3 }}>
                        {trendData.length > 0 ? (
                            <ChartContainer config={{ "Expense": { color: "hsl(var(--chart-1))" } }} className="h-[300px] w-full">
                                <LineChart data={trendData} margin={{ top: 20 }}>
                                    <CartesianGrid strokeDasharray="3 3" />
                                    <XAxis dataKey="date" />
                                    <Legend />
                                    {Object.keys(trendData[0] || {}).filter(k => k !== 'date').map((key, idx) => (
                                        <Line key={key} type="monotone" dataKey={key} stroke={`hsl(${idx * 60}, 70%, 50%)`} name={key} />
                                    ))}
                                    <ChartTooltip content={<ChartTooltipContent formatter={(value) => numeral(value).format('0,0.00')} />} />
                                </LineChart>
                            </ChartContainer>
                        ) : (
                            <Typography variant="body2" color="text.secondary" sx={{ textAlign: 'center', py: 4 }}>No trend data available for selected period</Typography>
                        )}
                    </CardContent>
                </Card>
            </Box>
        </AuthenticatedLayout>
    );
}
