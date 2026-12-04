import { Router } from "express";
import { accountsController as c } from "./accounts.controller.ts";

export const accountRoutes = Router();
accountRoutes.get("/", c.list);
accountRoutes.post("/", c.create);
accountRoutes.put("/:id", c.update);
accountRoutes.delete("/:id", c.remove);
accountRoutes.post("/:id/restore", c.restore);
