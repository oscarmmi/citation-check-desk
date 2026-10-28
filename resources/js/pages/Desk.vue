<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type UnsupportedSpan = {
    sentence: string;
    score: number;
    explanation: string;
};

type Example = {
    id: number;
    title: string;
    answer_text: string;
    sources: string[];
    supported: boolean;
    unsupported_spans: UnsupportedSpan[];
};

type SourceChunk = {
    id: number;
    title: string;
    content: string;
};

type SentenceResult = {
    sentence: string;
    supported: boolean;
    score: number;
    source_index: number | null;
};

type CheckResult = {
    id: number;
    supported: boolean;
    sentences: SentenceResult[];
    unsupported_spans: UnsupportedSpan[];
    sentence_count: number;
    threshold: number;
};

const props = defineProps<{
    sourceChunks: SourceChunk[];
    examples: Example[];
}>();

const initialExample =
    props.examples.find((example) => !example.supported) ?? props.examples[0];
const selectedExampleId = ref<number | null>(initialExample?.id ?? null);
const answerText = ref(initialExample?.answer_text ?? '');
const sourcesText = ref(
    (
        initialExample?.sources ??
        props.sourceChunks.map((source) => source.content)
    ).join('\n\n'),
);
const result = ref<CheckResult | null>(null);
const isChecking = ref(false);
const errorMessage = ref('');

const sourceList = computed(() =>
    sourcesText.value
        .split(/\n\s*\n/)
        .map((source) => source.trim())
        .filter(Boolean),
);

const supportedCount = computed(
    () =>
        result.value?.sentences.filter((sentence) => sentence.supported)
            .length ?? 0,
);

function loadExample(example: Example) {
    selectedExampleId.value = example.id;
    answerText.value = example.answer_text;
    sourcesText.value = example.sources.join('\n\n');
    result.value = null;
    errorMessage.value = '';
}

function loadAllSources() {
    sourcesText.value = props.sourceChunks
        .map((source) => source.content)
        .join('\n\n');
    errorMessage.value = '';
}

async function runCheck() {
    errorMessage.value = '';
    result.value = null;
    isChecking.value = true;

    try {
        const token = document.querySelector<HTMLMetaElement>(
            'meta[name="csrf-token"]',
        )?.content;
        const response = await fetch('/checks', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
            },
            body: JSON.stringify({
                answer_text: answerText.value,
                sources: sourceList.value,
            }),
        });

        const payload = await response.json();
        if (!response.ok) {
            errorMessage.value =
                payload.message ??
                'We could not check this answer. Review the inputs and try again.';
            return;
        }

        result.value = payload as CheckResult;
        selectedExampleId.value = null;
    } catch {
        errorMessage.value =
            'The desk could not reach the checker. Please try again.';
    } finally {
        isChecking.value = false;
    }
}
</script>

<template>
    <Head title="Citation Check Desk">
        <meta
            name="description"
            content="A deterministic citation audit desk for checking whether answer sentences are grounded in source chunks."
        />
    </Head>

    <main class="min-h-screen bg-[#f5f5f1] text-[#19211f]">
        <div class="mx-auto max-w-[1440px] px-5 pt-6 pb-12 sm:px-8 lg:px-12">
            <header
                class="flex items-center justify-between border-b border-[#dddfd8] pb-5"
            >
                <a
                    href="/"
                    class="flex items-center gap-3"
                    aria-label="Citation Check Desk home"
                >
                    <span
                        class="grid size-10 place-items-center rounded-xl bg-[#183d35] text-[#d9f3a4] shadow-sm"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            class="size-5"
                            aria-hidden="true"
                        >
                            <path
                                d="M8 12.5 10.5 15l5.5-6"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <path
                                d="M12 3.5 19 6v5.3c0 4.2-2.8 7.7-7 9.2-4.2-1.5-7-5-7-9.2V6l7-2.5Z"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </span>
                    <span>
                        <span
                            class="block text-[15px] font-semibold tracking-[-0.03em]"
                            >Citation Check Desk</span
                        >
                        <span
                            class="block text-[11px] font-medium tracking-[0.12em] text-[#737b75] uppercase"
                            >Harbor Desk · Evaluation lab</span
                        >
                    </span>
                </a>
                <div
                    class="hidden items-center gap-2 rounded-full border border-[#d8e4d1] bg-[#edf4e8] px-3.5 py-2 text-xs font-medium text-[#325c39] sm:flex"
                >
                    <span class="size-1.5 rounded-full bg-[#5c9c61]"></span>
                    Deterministic check · no API key required
                </div>
                <span
                    class="grid size-9 place-items-center rounded-full border border-[#d8dfd7] bg-white text-xs font-semibold text-[#51645a] sm:hidden"
                    >AI</span
                >
            </header>

            <section
                class="grid gap-8 py-9 md:grid-cols-[1fr_auto] md:items-end md:gap-12 md:py-12"
            >
                <div class="max-w-3xl">
                    <p
                        class="mb-3 flex items-center gap-2 text-[11px] font-semibold tracking-[0.18em] text-[#527b69] uppercase"
                    >
                        <span class="h-px w-6 bg-[#92ae8f]"></span>
                        Grounding, sentence by sentence
                    </p>
                    <h1
                        class="max-w-2xl text-[clamp(2.25rem,5vw,4.25rem)] leading-[1.03] font-semibold tracking-[-0.065em] text-[#18231f]"
                    >
                        Make every citation
                        <span
                            class="font-serif font-normal text-[#718957] italic"
                            >earn its place.</span
                        >
                    </h1>
                    <p
                        class="mt-4 max-w-xl text-[15px] leading-7 text-[#68716b]"
                    >
                        Check an answer against the exact source chunks behind
                        it. Strong overlap is a signal; unsupported claims stay
                        visible for review.
                    </p>
                </div>
                <div
                    class="flex items-center gap-5 rounded-2xl border border-[#e0e2dc] bg-white/70 px-5 py-4 md:min-w-[260px]"
                >
                    <div
                        class="grid size-11 shrink-0 place-items-center rounded-full bg-[#edf2e8] text-[#56734d]"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            class="size-5"
                            aria-hidden="true"
                        >
                            <path
                                d="M4 18V6m0 12h16M8 15l3-4 3 2 5-7"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <circle
                                cx="19"
                                cy="6"
                                r="1.4"
                                fill="currentColor"
                            />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-[#7c847e]">
                            Decision method
                        </p>
                        <p class="mt-1 text-sm font-semibold text-[#293832]">
                            Token cosine similarity
                        </p>
                        <p class="mt-1 text-[11px] text-[#7c847e]">
                            Threshold ≥ 0.42 · all claims checked
                        </p>
                    </div>
                </div>
            </section>

            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div
                    class="flex items-center gap-2 text-xs font-semibold text-[#69726b]"
                >
                    <span
                        class="grid size-6 place-items-center rounded-md bg-[#e6e9e1] text-[10px] text-[#526057]"
                        >01</span
                    >
                    Try a sample answer
                </div>
                <p class="text-xs text-[#8a918b]">
                    Seeded Harbor Desk FAQ · fictional example content
                </p>
            </div>

            <div class="mb-5 grid gap-3 sm:grid-cols-2">
                <button
                    v-for="example in examples"
                    :key="example.id"
                    type="button"
                    class="group flex items-center justify-between rounded-xl border px-4 py-3.5 text-left transition-colors"
                    :class="
                        selectedExampleId === example.id
                            ? 'border-[#8ca181] bg-[#f0f4ec] shadow-[0_1px_2px_rgba(32,49,38,0.04)]'
                            : 'border-[#e0e2dc] bg-white/75 hover:border-[#b6c1ae] hover:bg-white'
                    "
                    @click="loadExample(example)"
                >
                    <span class="flex items-center gap-3">
                        <span
                            class="grid size-8 place-items-center rounded-lg"
                            :class="
                                example.supported
                                    ? 'bg-[#eaf3e8] text-[#4f8a5b]'
                                    : 'bg-[#fff0e9] text-[#c36d43]'
                            "
                        >
                            <svg
                                v-if="example.supported"
                                viewBox="0 0 24 24"
                                fill="none"
                                class="size-4"
                                aria-hidden="true"
                            >
                                <path
                                    d="m5 12 4 4L19 6"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            <svg
                                v-else
                                viewBox="0 0 24 24"
                                fill="none"
                                class="size-4"
                                aria-hidden="true"
                            >
                                <path
                                    d="M12 8v4m0 4h.01M10.3 4.9 2.8 18a1.3 1.3 0 0 0 1.1 2h16.2a1.3 1.3 0 0 0 1.1-2L13.7 4.9a2 2 0 0 0-3.4 0Z"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                        </span>
                        <span>
                            <span
                                class="block text-sm font-semibold text-[#303a34]"
                                >{{ example.title }}</span
                            >
                            <span class="mt-0.5 block text-xs text-[#838b84]">{{
                                example.supported
                                    ? 'Every sentence has a matching source'
                                    : `${example.unsupported_spans.length} unsupported sentence to find`
                            }}</span>
                        </span>
                    </span>
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        class="size-4 text-[#a3aaa2] transition-transform group-hover:translate-x-0.5"
                        aria-hidden="true"
                    >
                        <path
                            d="M5 12h14m-6-6 6 6-6 6"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </button>
            </div>

            <section
                class="grid overflow-hidden rounded-2xl border border-[#dfe2db] bg-white shadow-[0_12px_36px_rgba(43,53,43,0.045)] lg:grid-cols-[1.02fr_0.98fr]"
            >
                <div
                    class="border-b border-[#e6e8e2] p-5 sm:p-7 lg:border-r lg:border-b-0 lg:p-8"
                >
                    <div class="mb-6 flex items-center justify-between">
                        <div>
                            <p
                                class="text-[11px] font-semibold tracking-[0.14em] text-[#879087] uppercase"
                            >
                                Input
                            </p>
                            <h2
                                class="mt-1 text-lg font-semibold tracking-[-0.03em] text-[#27332c]"
                            >
                                Answer & sources
                            </h2>
                        </div>
                        <span
                            class="rounded-md bg-[#f2f3ef] px-2.5 py-1.5 text-[10px] font-semibold tracking-[0.08em] text-[#788178] uppercase"
                            >02 · Compose</span
                        >
                    </div>

                    <form class="space-y-5" @submit.prevent="runCheck">
                        <label class="block">
                            <span
                                class="mb-2 flex items-center justify-between text-xs font-semibold text-[#4b5750]"
                            >
                                <span>LLM answer</span>
                                <span class="font-normal text-[#9aa19a]"
                                    >{{ answerText.length.toLocaleString() }} /
                                    10,000</span
                                >
                            </span>
                            <textarea
                                v-model="answerText"
                                rows="7"
                                maxlength="10000"
                                required
                                placeholder="Paste the answer you want to verify…"
                                class="w-full resize-y rounded-xl border border-[#dfe3dc] bg-[#fbfcfa] px-4 py-3.5 text-[13px] leading-6 text-[#39443d] transition outline-none placeholder:text-[#a5aca5] focus:border-[#82987c] focus:bg-white focus:ring-4 focus:ring-[#9cb092]/15"
                            ></textarea>
                        </label>

                        <div>
                            <div
                                class="mb-2 flex items-center justify-between gap-2"
                            >
                                <label
                                    for="source-chunks"
                                    class="text-xs font-semibold text-[#4b5750]"
                                    >Retrieved source chunks</label
                                >
                                <button
                                    type="button"
                                    class="text-[11px] font-semibold text-[#59745a] underline decoration-[#c1ceb9] underline-offset-4 hover:text-[#294a32]"
                                    @click="loadAllSources"
                                >
                                    Load all 3 FAQ chunks
                                </button>
                            </div>
                            <textarea
                                id="source-chunks"
                                v-model="sourcesText"
                                rows="8"
                                required
                                placeholder="Paste source text here. Separate chunks with a blank line."
                                class="w-full resize-y rounded-xl border border-[#dfe3dc] bg-[#fbfcfa] px-4 py-3.5 font-mono text-[11px] leading-[1.7] text-[#526057] transition outline-none placeholder:font-sans placeholder:text-[#a5aca5] focus:border-[#82987c] focus:bg-white focus:ring-4 focus:ring-[#9cb092]/15"
                            ></textarea>
                            <div
                                class="mt-2 flex items-center justify-between text-[11px] text-[#929a93]"
                            >
                                <span>Separate chunks with a blank line</span>
                                <span
                                    >{{ sourceList.length }}
                                    {{
                                        sourceList.length === 1
                                            ? 'chunk'
                                            : 'chunks'
                                    }}</span
                                >
                            </div>
                        </div>

                        <div
                            v-if="errorMessage"
                            role="alert"
                            class="rounded-lg border border-[#f0d5c8] bg-[#fff7f3] px-3.5 py-3 text-xs leading-5 text-[#a44f31]"
                        >
                            {{ errorMessage }}
                        </div>

                        <button
                            type="submit"
                            :disabled="
                                isChecking ||
                                !answerText.trim() ||
                                sourceList.length === 0
                            "
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#1d4438] px-5 py-3.5 text-sm font-semibold text-white shadow-[0_2px_4px_rgba(22,55,43,0.16)] transition hover:bg-[#285747] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#6a9079] disabled:cursor-not-allowed disabled:opacity-55"
                        >
                            <svg
                                v-if="isChecking"
                                viewBox="0 0 24 24"
                                fill="none"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            >
                                <circle
                                    cx="12"
                                    cy="12"
                                    r="9"
                                    stroke="currentColor"
                                    stroke-opacity=".28"
                                    stroke-width="2.5"
                                />
                                <path
                                    d="M21 12a9 9 0 0 0-9-9"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                />
                            </svg>
                            <svg
                                v-else
                                viewBox="0 0 24 24"
                                fill="none"
                                class="size-4"
                                aria-hidden="true"
                            >
                                <path
                                    d="M9 3H5a2 2 0 0 0-2 2v4m12-6h4a2 2 0 0 1 2 2v4M3 15v4a2 2 0 0 0 2 2h4m12-6v4a2 2 0 0 1-2 2h-4M8 12l2.5 2.5L16.5 9"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            {{
                                isChecking
                                    ? 'Checking each sentence…'
                                    : 'Check citations'
                            }}
                        </button>
                        <p
                            class="text-center text-[10px] leading-4 text-[#9aa19a]"
                        >
                            Overlap decides support. An optional language model
                            can only explain flagged spans.
                        </p>
                    </form>
                </div>

                <div class="bg-[#fcfcfa] p-5 sm:p-7 lg:p-8">
                    <div class="mb-6 flex items-center justify-between">
                        <div>
                            <p
                                class="text-[11px] font-semibold tracking-[0.14em] text-[#879087] uppercase"
                            >
                                Analysis
                            </p>
                            <h2
                                class="mt-1 text-lg font-semibold tracking-[-0.03em] text-[#27332c]"
                            >
                                Grounding report
                            </h2>
                        </div>
                        <span
                            class="rounded-md bg-[#f0f1ed] px-2.5 py-1.5 text-[10px] font-semibold tracking-[0.08em] text-[#788178] uppercase"
                            >03 · Review</span
                        >
                    </div>

                    <template v-if="result">
                        <div
                            class="mb-5 flex items-center justify-between rounded-xl border px-4 py-3.5"
                            :class="
                                result.supported
                                    ? 'border-[#d4e5d3] bg-[#f1f7ef]'
                                    : 'border-[#f0d9ce] bg-[#fff5ef]'
                            "
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="grid size-9 place-items-center rounded-full"
                                    :class="
                                        result.supported
                                            ? 'bg-[#e0efdd] text-[#488053]'
                                            : 'bg-[#fae5d9] text-[#be6741]'
                                    "
                                >
                                    <svg
                                        v-if="result.supported"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        class="size-5"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="m5 12 4 4L19 6"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                    <svg
                                        v-else
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        class="size-5"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M12 8v4m0 4h.01M10.3 4.9 2.8 18a1.3 1.3 0 0 0 1.1 2h16.2a1.3 1.3 0 0 0 1.1-2L13.7 4.9a2 2 0 0 0-3.4 0Z"
                                            stroke="currentColor"
                                            stroke-width="1.7"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                </span>
                                <span>
                                    <span
                                        class="block text-sm font-semibold"
                                        :class="
                                            result.supported
                                                ? 'text-[#365f3d]'
                                                : 'text-[#995233]'
                                        "
                                        >{{
                                            result.supported
                                                ? 'All claims grounded'
                                                : 'Unsupported claims found'
                                        }}</span
                                    >
                                    <span
                                        class="mt-0.5 block text-[11px]"
                                        :class="
                                            result.supported
                                                ? 'text-[#6f8b71]'
                                                : 'text-[#ad7961]'
                                        "
                                        >Check #{{ result.id }} · threshold
                                        {{ result.threshold.toFixed(2) }}</span
                                    >
                                </span>
                            </div>
                            <div class="text-right">
                                <p
                                    class="text-xl leading-none font-semibold tracking-[-0.05em]"
                                    :class="
                                        result.supported
                                            ? 'text-[#42734b]'
                                            : 'text-[#b65e39]'
                                    "
                                >
                                    {{ supportedCount }}/{{
                                        result.sentence_count
                                    }}
                                </p>
                                <p
                                    class="mt-1 text-[9px] font-semibold tracking-[0.1em] text-[#959b94] uppercase"
                                >
                                    supported
                                </p>
                            </div>
                        </div>

                        <div class="mb-3 flex items-center justify-between">
                            <p
                                class="text-[11px] font-semibold tracking-[0.1em] text-[#838c84] uppercase"
                            >
                                Sentence-level evidence
                            </p>
                            <p class="text-[10px] text-[#a0a69f]">
                                Cosine similarity
                            </p>
                        </div>
                        <div class="space-y-2.5">
                            <article
                                v-for="(item, index) in result.sentences"
                                :key="`${index}-${item.sentence}`"
                                class="rounded-xl border px-4 py-3.5"
                                :class="
                                    item.supported
                                        ? 'border-[#e4e8e0] bg-white'
                                        : 'border-[#efd4c6] bg-[#fff8f4]'
                                "
                            >
                                <div class="flex items-start gap-3">
                                    <span
                                        class="mt-0.5 grid size-[19px] shrink-0 place-items-center rounded-full text-[9px] font-bold"
                                        :class="
                                            item.supported
                                                ? 'bg-[#e7f1e5] text-[#52805a]'
                                                : 'bg-[#fbe7dc] text-[#b46241]'
                                        "
                                    >
                                        {{ item.supported ? '✓' : '!' }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="text-[12px] leading-[1.7] text-[#38443c]"
                                        >
                                            {{ item.sentence }}
                                        </p>
                                        <div
                                            class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px]"
                                        >
                                            <span
                                                class="font-medium"
                                                :class="
                                                    item.supported
                                                        ? 'text-[#5d8460]'
                                                        : 'text-[#b16849]'
                                                "
                                                >{{
                                                    item.supported
                                                        ? `Source ${Number(item.source_index) + 1} match`
                                                        : 'No matching source'
                                                }}</span
                                            >
                                            <span class="text-[#9aa19a]"
                                                >score
                                                {{
                                                    item.score.toFixed(2)
                                                }}</span
                                            >
                                        </div>
                                        <p
                                            v-if="!item.supported"
                                            class="mt-2 border-t border-[#f2e1d8] pt-2 text-[11px] leading-5 text-[#8a6354]"
                                        >
                                            {{
                                                result.unsupported_spans.find(
                                                    (span) =>
                                                        span.sentence ===
                                                        item.sentence,
                                                )?.explanation
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <div
                            class="mt-5 rounded-xl border border-[#e4e7e0] bg-white px-4 py-3.5"
                        >
                            <p
                                class="text-[10px] font-semibold tracking-[0.1em] text-[#899189] uppercase"
                            >
                                What this means
                            </p>
                            <p
                                class="mt-1.5 text-[11px] leading-5 text-[#737d74]"
                            >
                                A match signals lexical overlap with one chunk,
                                not proof of truth. Review each flagged sentence
                                before relying on an answer.
                            </p>
                        </div>
                    </template>

                    <div
                        v-else
                        class="flex min-h-[440px] flex-col items-center justify-center rounded-xl border border-dashed border-[#d9ded6] bg-white/60 px-8 py-10 text-center"
                    >
                        <div
                            class="relative mb-5 grid size-[68px] place-items-center rounded-[22px] bg-[#eef2e9] text-[#68825e]"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                class="size-8"
                                aria-hidden="true"
                            >
                                <path
                                    d="M7 4.75h7l4 4v10.5H7a2 2 0 0 1-2-2v-10.5a2 2 0 0 1 2-2Z"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    stroke-linejoin="round"
                                />
                                <path
                                    d="M14 4.75v4h4M8.5 12h6m-6 3h6"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            <span
                                class="absolute -right-1 -bottom-1 grid size-6 place-items-center rounded-full border-2 border-white bg-[#dbe9d4] text-[10px] font-bold text-[#55754c]"
                                >?</span
                            >
                        </div>
                        <p class="text-sm font-semibold text-[#48554b]">
                            Your evidence report will appear here
                        </p>
                        <p
                            class="mt-2 max-w-[280px] text-xs leading-5 text-[#89928a]"
                        >
                            Run a check to see which sentences match a source
                            chunk and which need another look.
                        </p>
                        <div
                            class="mt-7 flex items-center gap-2 text-[10px] font-medium text-[#8a9589]"
                        >
                            <span
                                class="size-1.5 rounded-full bg-[#8cab7c]"
                            ></span>
                            {{ sourceList.length }} source chunks ready
                            <span class="mx-1 h-3 w-px bg-[#d9ded7]"></span>
                            <span class="font-mono">≥ 0.42</span> cosine
                            threshold
                        </div>
                    </div>

                    <div class="mt-5 border-t border-[#e7e9e3] pt-4">
                        <div
                            class="flex items-center justify-between text-[10px] text-[#929a93]"
                        >
                            <span
                                class="font-semibold tracking-[0.09em] uppercase"
                                >Evaluation pipeline</span
                            >
                            <span>Local-first · reproducible</span>
                        </div>
                        <div
                            class="mt-3 flex items-center gap-2 text-[10px] font-medium text-[#657067]"
                        >
                            <span class="rounded-md bg-[#eef1eb] px-2 py-1.5"
                                >Answer + sources</span
                            >
                            <span class="text-[#a5ada4]">→</span>
                            <span class="rounded-md bg-[#eef1eb] px-2 py-1.5"
                                >Token overlap</span
                            >
                            <span class="text-[#a5ada4]">→</span>
                            <span
                                class="rounded-md bg-[#f9eee7] px-2 py-1.5 text-[#a56446]"
                                >Unsupported spans</span
                            >
                        </div>
                    </div>
                </div>
            </section>

            <footer
                class="mt-5 flex flex-col gap-2 text-[10px] text-[#919991] sm:flex-row sm:items-center sm:justify-between"
            >
                <p>
                    Built for transparent answer evaluation · fictional Harbor
                    Desk FAQ data
                </p>
                <p>
                    Deterministic support decision · optional Gemini
                    explanations only
                </p>
            </footer>
        </div>
    </main>
</template>
