import { Router } from "express";
import { categoriesController as c } from "./categories.controller.ts";

export const categoryRoutes = Router();
categoryRoutes.get("/", c.list);
categoryRoutes.post("/", c.create);
categoryRoutes.put("/:id", c.update);
categoryRoutes.delete("/:id", c.remove);
categoryRoutes.post("/:id/restore", c.restore);
