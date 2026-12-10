import { loader } from '@monaco-editor/react';
import * as monaco from 'monaco-editor';
import EditorWorker from 'monaco-editor/editor/editor.worker?worker';

// Monaco from the bundle, never from the CDN that @monaco-editor/react loads by default (fonts and libraries come from npm).
// The exercises are PHP, which has no language worker: the base editor worker is enough.
self.MonacoEnvironment = { getWorker: () => new EditorWorker() };

loader.config({ monaco });
