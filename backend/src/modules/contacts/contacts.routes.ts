import { Router } from "express";
import { contactsController as c } from "./contacts.controller.ts";

export const contactRoutes = Router();
contactRoutes.get("/", c.list);
contactRoutes.get("/:id", c.detail);
contactRoutes.post("/", c.create);
contactRoutes.put("/:id", c.update);
contactRoutes.delete("/:id", c.remove);
contactRoutes.post("/:id/restore", c.restore);
