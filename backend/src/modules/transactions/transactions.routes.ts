import { Router } from "express";
import { transactionsController as c } from "./transactions.controller.ts";
import { transactionAttachmentRoutes } from "../attachments/attachments.routes.ts";

/**
 * One ledger for all kinds. The UI's "Transactions" page uses ?scope=standard,
 * the "Debts & Loans" page uses ?scope=debt&contactId=…
 */
export const transactionRoutes = Router();
transactionRoutes.get("/", c.list);
transactionRoutes.get("/:id", c.get);
transactionRoutes.post("/", c.create);
transactionRoutes.put("/:id", c.update);
transactionRoutes.delete("/:id", c.remove);
transactionRoutes.use("/:id/attachments", transactionAttachmentRoutes);
