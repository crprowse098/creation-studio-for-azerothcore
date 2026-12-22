import {
    createSignal,
    createMemo,
    For,
    Show
} from "solid-js";

import {
    AssetManager,
    GameData,
    HttpDataSource,
    type M2Instance,
    type CharacterItem,
    EquipmentSlot
} from "@roboto_/wotlk-viewer-core";

import {
    Creature,
    WowViewer
} from "@roboto_/wotlk-viewer-solid";

const assets = new AssetManager(
    new HttpDataSource("/creationstudio/viewer-data.php")
);

const gameData = new GameData(assets);

export function CreaturePreview() {
    const params = new URLSearchParams(window.location.search);

    const initialId = Number(params.get("display")) || 31119;

    const [displayId, setDisplayId] = createSignal(initialId);
    const [animation, setAnimation] = createSignal(0);
    const [animations, setAnimations] = createSignal<number[]>([]);
    const [status, setStatus] = createSignal("Loading creature...");
    const [error, setError] = createSignal("");
    const [revision, setRevision] = createSignal(0);
    const [equipment, setEquipment] = createSignal<CharacterItem[]>([]);
    const [equipmentNote, setEquipmentNote] = createSignal("");
    const [appearanceNote, setAppearanceNote] = createSignal("");
    const entry = Number(params.get("entry"));
    // The entry is optional: display-only browser rows must not guess whose weapons to show.
    if (Number.isSafeInteger(entry) && entry > 0 && entry <= 4294967295) {
        const url = new URL("/creationstudio/", window.location.origin);
        url.search = new URLSearchParams({ref_api:"equipment",kind:"creature",id:String(entry),display:String(initialId)}).toString();
        void fetch(url, {credentials:"same-origin",cache:"no-store"}).then(async res => {
            if (!res.ok) throw new Error("Equipment unavailable");
            const result = await res.json();
            if (!Array.isArray(result.items)) throw new Error("Invalid equipment response");
            const items: CharacterItem[] = result.items.flatMap((row: {slot:number;itemEntry:number;displayId:number;inventoryType:number}) =>
                [EquipmentSlot.MainHand, EquipmentSlot.OffHand, EquipmentSlot.Ranged].includes(row.slot)
                && Number.isInteger(row.displayId) && row.displayId > 0
                && Number.isInteger(row.itemEntry) && row.itemEntry > 0
                && Number.isInteger(row.inventoryType) && row.inventoryType >= 0 && row.inventoryType <= 28
                ? [{slot:row.slot,itemEntry:row.itemEntry,displayId:row.displayId,inventoryType:row.inventoryType}] : []);
            setEquipment(items);
            if (result.setId) setEquipmentNote("Template equipment set #" + result.setId + " (spawn overrides not shown)");
        }).catch(() => setEquipmentNote("Template equipment unavailable; showing display appearance."));
    }


    const names = createMemo<Map<number, string> | undefined>(
        () => gameData.animationNames(),
        { loadingValue: undefined }
    );

    function onLoad(inst: M2Instance) {
        const ids = inst.model.animationIds();

        setAnimations(ids);

        if (ids.length && !ids.includes(animation())) {
            setAnimation(ids[0]);
        }

        setAppearanceNote(inst.previewNotice);
        setStatus("");
        setError("");
    }

    function onError(e: unknown) {
        setStatus("");
        setError(e instanceof Error ? e.message : String(e));
    }

    function reset() {
        setAnimation(0);
        setStatus("Loading creature...");
        setError("");
        setRevision(v => v + 1);
    }

    return (
        <div class="preview-app">
            <header class="preview-header">
                <span>CREATURE PREVIEW</span>
                <span>Display #{displayId()}</span>
            </header>

            <main class="preview-stage">
                <For each={[revision()]}>
                    {() => (
                        <WowViewer>
                            <Creature
                                assets={assets}
                                gameData={gameData}
                                displayId={displayId()}
                                equipment={equipment()}
                                animation={animation()}
                                onLoad={onLoad}
                                onError={onError}
                            />
                        </WowViewer>
                    )}
                </For>

                <Show when={status()}>
                    <div class="preview-status">{status()}</div>
                </Show>

                <Show when={error()}>
                    <div class="preview-error">{error()}</div>
                </Show>
            </main>

            <footer class="preview-controls">
                <label title="Choose the creature animation">
                    Animation
                    <select
                        value={animation()}
                        onChange={e =>
                            setAnimation(Number(e.currentTarget.value))
                        }
                    >
                        <For each={animations()}>
                            {id => (
                                <option
                                    value={id}
                                    selected={id === animation()}
                                >
                                    {names()?.get(id) ?? `Animation ${id}`}
                                </option>
                            )}
                        </For>
                    </select>
                </label>

                <button
                    title="Reset model and camera"
                    onClick={reset}
                >
                    Reset
                </button>

                <button
                    title="Open fullscreen preview"
                    onClick={() => {
                        if (document.fullscreenElement) {
                            void document.exitFullscreen();
                        } else {
                            void document.documentElement.requestFullscreen();
                        }
                    }}
                >
                    Fullscreen
                </button>
            </footer>

            <div class="preview-hint">
                Drag to rotate · Scroll to zoom
                <Show when={appearanceNote()}><div role="status">{appearanceNote()}</div></Show>
                <Show when={equipmentNote()}><div>{equipmentNote()}</div></Show>
            </div>
        </div>
    );
}
