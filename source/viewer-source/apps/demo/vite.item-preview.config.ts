import { defineConfig, defaultClientConditions } from "vite";
import solid from "@solidjs/vite-plugin";
import { fileURLToPath } from "node:url";

export default defineConfig({
    base: "/creationstudio/item-viewer/",
    plugins: [solid()],
    resolve: {
        conditions: [
            "wotlk-source",
            ...defaultClientConditions
        ]
    },
    build: {
        outDir: "dist-item-preview",
        emptyOutDir: true,
        rollupOptions: {
            input: fileURLToPath(
                new URL("./item-preview.html", import.meta.url)
            )
        }
    }
});
