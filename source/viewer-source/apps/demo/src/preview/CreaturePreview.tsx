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
    type M2Instance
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
            </div>
        </div>
    );
}
