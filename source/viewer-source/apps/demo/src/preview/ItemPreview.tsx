import { createSignal, For, Show } from "solid-js";

import {
    AssetManager,
    GameData,
    HttpDataSource
} from "@roboto_/wotlk-viewer-core";

import {
    Item,
    WowViewer
} from "@roboto_/wotlk-viewer-solid";

const assets = new AssetManager(
    new HttpDataSource("/creationstudio/viewer-data.php")
);

const gameData = new GameData(assets);

export function ItemPreview() {
    const params = new URLSearchParams(window.location.search);

    const requested = Number(params.get("display"));
    const initialId = Number.isSafeInteger(requested)
        && requested > 0 ? requested : 65153;

    const [displayId, setDisplayId] = createSignal(initialId);
    const [status, setStatus] = createSignal("Loading item...");
    const [error, setError] = createSignal("");
    const [revision, setRevision] = createSignal(0);
    const [right, setRight] = createSignal(false);

    function reset() {
        setStatus("Loading item...");
        setError("");
        setRevision(v => v + 1);
    }

    function onError(e: unknown) {
        setStatus("");
        setError(
            e instanceof Error ? e.message : String(e)
        );
    }

    return (
        <div class="preview-app">

            <header class="preview-header">
                <span>ITEM PREVIEW</span>
                <span>Display #{displayId()}</span>
            </header>

            <main class="preview-stage">

                <For each={[revision()]}>
                    {() => (
                        <WowViewer>
                            <Item
                                assets={assets}
                                gameData={gameData}
                                item={{
                                    displayId: displayId(),
                                    right: right()
                                }}
                                onLoadStart={() => {
                                    setStatus("Loading item...");
                                    setError("");
                                }}
                                onLoad={() => {
                                    setStatus("");
                                    setError("");
                                }}
                                onError={onError}
                            />
                        </WowViewer>
                    )}
                </For>

                <Show when={status()}>
                    <div class="preview-status">
                        {status()}
                    </div>
                </Show>

                <Show when={error()}>
                    <div class="preview-error">
                        {error()}
                    </div>
                </Show>

            </main>

            <footer class="preview-controls">

                <label>
                    Test appearance
                    <select
                        value={displayId()}
                        onChange={e => {
                            setDisplayId(
                                Number(e.currentTarget.value)
                            );
                            reset();
                        }}
                    >
                        <option value={displayId()}>
                            Current display #{displayId()}
                        </option>
                        <option value="65153">
                            Shadowmourne
                        </option>
                        <option value="30606">
                            Thunderfury
                        </option>
                        <option value="45479">
                            Warglaive - Main Hand
                        </option>
                        <option value="45481">
                            Warglaive - Off Hand
                        </option>
                        <option value="48907">
                            Sword Breaker's Bulwark
                        </option>
                    </select>
                </label>

                <button onClick={() => {
                    setRight(v => !v);
                    reset();
                }}>
                    {right() ? "Right model" : "Left model"}
                </button>

                <button onClick={reset}>
                    Reset
                </button>

                <button onClick={() => {
                    if (document.fullscreenElement) {
                        void document.exitFullscreen();
                    } else {
                        void document.documentElement
                            .requestFullscreen();
                    }
                }}>
                    Fullscreen
                </button>

            </footer>

            <div class="preview-hint">
                Drag to rotate · Scroll to zoom
            </div>

        </div>
    );
}
