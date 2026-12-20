import { defaultRoots, FileResolver } from "./files.js";

async function main() {
    const resolver = new FileResolver(
        await defaultRoots("/opt/wotlk-assets")
    );

    const paths = [
        "SPELLS/T_VFX_FIRE_ANIM02_128_DESAT.BLP",
        "SPELLS/T_VFX_FLARE05_32.BLP",
        "SPELLS/T_VFX_FLARE05_A64.BLP",
        "CREATURE/SNOWFLAKECREATURE/T_VFX_FREEZE_C.BLP",
        "SPELLS/T_VFX_FIRE01_A64_BLANK4.BLP"
    ];

    let passed = 0;

    console.log("\n===== TEXTURE RESOLUTION TEST =====\n");

    for (const path of paths) {
        const result = await resolver.resolve(path);

        if (result) {
            console.log("PASS:", path);
            console.log("      " + result);
            passed++;
        } else {
            console.log("FAIL:", path);
        }
    }

    const traversal = await resolver.resolve("../package.json");
    const missing = await resolver.resolve("does/not/exist.blp");

    console.log("\n===== SECURITY AND MISSING FILE TESTS =====");

    console.log(
        "Directory traversal:",
        traversal === null ? "PASS" : "FAIL"
    );

    console.log(
        "Nonexistent file:",
        missing === null ? "PASS" : "FAIL"
    );

    console.log(`\nTextures resolved: ${passed}/${paths.length}`);

    if (
        passed !== paths.length ||
        traversal !== null ||
        missing !== null
    ) {
        process.exitCode = 1;
    }
}

main().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
