import React, { useEffect, useState } from "react";
import { Dialog, CircularProgress, Box, Button, DialogActions, DialogContent } from "@mui/material";
import { ReceiptDisplay } from "@/Pages/Sale/ReceiptDisplay";

export default function PrintReceiptModal({
    open,
    onClose,
    receiptData,
}) {
    const [localReceiptData, setLocalReceiptData] = useState(receiptData);
    const [printing, setPrinting] = useState(false);

    useEffect(() => {
        setLocalReceiptData(receiptData);
    }, [receiptData]);

    const isLoading = !localReceiptData;

    const handlePrint = () => {
        setPrinting(true);
        setTimeout(() => {
            window.print();
            setPrinting(false);
        }, 300);
    };

    return (
        <Dialog
            open={open}
            onClose={onClose}
            hideBackdrop={true}
            fullWidth
            maxWidth="sm"
            slotProps={{
                paper: {
                    sx: {
                        position: "fixed",
                        left: "50%",
                        top: "50%",
                        transform: "translate(-50%, -50%)",
                        zIndex: 9999,
                        opacity: 1,
                        pointerEvents: "auto",
                        maxHeight: "90vh",
                        overflow: "auto",
                    }
                }
            }}
        >
            {isLoading ? (
                <Box
                    sx={{
                        display: "flex",
                        justifyContent: "center",
                        alignItems: "center",
                        padding: 4,
                    }}
                >
                    <CircularProgress />
                </Box>
            ) : (
                <>
                    <DialogContent sx={{ p: 0 }}>
                        <ReceiptDisplay
                            sale={localReceiptData?.sale}
                            salesItems={localReceiptData?.salesItems}
                            settings={localReceiptData?.settings}
                            user_name={localReceiptData?.user_name}
                            credit_sale={false}
                            autoTriggerPrint={true}
                            hideActionButtons={true}
                        />
                    </DialogContent>
                    <DialogActions sx={{ justifyContent: 'center', gap: 2, pb: 3 }}>
                        <Button
                            onClick={onClose}
                            variant="outlined"
                            size="large"
                            sx={{ minWidth: 120 }}
                        >
                            Cancel
                        </Button>
                        <Button
                            onClick={handlePrint}
                            variant="contained"
                            size="large"
                            disabled={printing}
                            sx={{ minWidth: 120 }}
                        >
                            {printing ? 'Printing...' : 'Print'}
                        </Button>
                    </DialogActions>
                </>
            )}
        </Dialog>
    );
}
