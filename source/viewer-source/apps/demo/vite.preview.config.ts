import { defineConfig, defaultClientConditions } from "vite";
import solid from "@solidjs/vite-plugin";
import { fileURLToPath } from "node:url";

export default defineConfig({
    base: "/creationstudio/viewer/",
    plugins: [solid()],
    resolve: {
        conditions: [
            "wotlk-source",
            ...defaultClientConditions
        ]
    },
    build: {
        outDir: "dist-preview",
        emptyOutDir: true,
        rollupOptions: {
            input: fileURLToPath(
                new URL("./preview.html", import.meta.url)
            )
        }
    }
});
