// Génère, depuis docs/api/openapi.yaml (source unique du contrat) :
//  - docs/api/openapi.json          lu par les tests de contrat PHP ;
//  - resources/js/api/schema.d.ts   types du client TypeScript partagé (web, PWA, Capacitor).
// Générateur volontairement minimal (sous-ensemble OpenAPI utilisé par le contrat),
// sans dépendance : openapi-typescript exige TypeScript 5 (le projet est en TypeScript 6).
// Usage : node scripts/api-contract.mjs [--check]
import { readFileSync, writeFileSync } from 'node:fs';
import { parse } from 'yaml';

const check = process.argv.includes('--check');
const spec = parse(readFileSync('docs/api/openapi.yaml', 'utf8'));

const refName = (ref) => ref.split('/').pop();
const resolve = (obj) => {
    if (!obj?.$ref) return obj;
    const [, , section, name] = obj.$ref.split('/');
    return spec.components[section][name];
};
const key = (k) => (/^[A-Za-z_$][\w$]*$/.test(k) ? k : JSON.stringify(k));

function ts(schema, indent = '') {
    if (!schema) return 'unknown';
    if (schema.$ref) return refName(schema.$ref);
    if (schema.allOf) return schema.allOf.map((s) => ts(s, indent)).join(' & ');
    if (schema.const !== undefined) return JSON.stringify(schema.const);
    if (schema.enum) return schema.enum.map((v) => JSON.stringify(v)).join(' | ');
    const types = Array.isArray(schema.type) ? schema.type : [schema.type];
    return types
        .map((type) => {
            switch (type) {
                case 'string':
                    return 'string';
                case 'integer':
                case 'number':
                    return 'number';
                case 'boolean':
                    return 'boolean';
                case 'null':
                    return 'null';
                case 'array':
                    return `${wrap(ts(schema.items, indent))}[]`;
                case 'object': {
                    const props = Object.entries(schema.properties ?? {});
                    if (props.length === 0)
                        return schema.additionalProperties ? `Record<string, ${ts(schema.additionalProperties, indent)}>` : 'Record<string, unknown>';
                    const required = new Set(schema.required ?? []);
                    const inner = indent + '    ';
                    const lines = props.map(([k, v]) => `${inner}${key(k)}${required.has(k) ? '' : '?'}: ${ts(v, inner)};`);
                    return `{\n${lines.join('\n')}\n${indent}}`;
                }
                default:
                    return 'unknown';
            }
        })
        .join(' | ');
}
const wrap = (t) => (t.includes(' ') && !t.startsWith('{') ? `(${t})` : t);

const out = ['/**', ' * Fichier généré par `npm run api:types` depuis docs/api/openapi.yaml. Ne pas modifier.', ' */', ''];
for (const [name, schema] of Object.entries(spec.components.schemas)) {
    out.push(`export type ${name} = ${ts(schema)};`, '');
}

out.push('/** Opérations de l’API v1, indexées par operationId. */', 'export interface ApiOperations {');
for (const [path, item] of Object.entries(spec.paths)) {
    for (const [method, op] of Object.entries(item)) {
        const params = (op.parameters ?? []).map(resolve);
        const pathParams = params.filter((p) => p.in === 'path');
        const query = params.filter((p) => p.in === 'query');
        const body = resolve(op.requestBody)?.content?.['application/json']?.schema;
        const okCode = Object.keys(op.responses).find((c) => c.startsWith('2'));
        const ok = resolve(op.responses[okCode])?.content?.['application/json']?.schema;
        out.push(`    ${op.operationId}: {`);
        out.push(`        method: ${JSON.stringify(method.toUpperCase())};`);
        out.push(`        path: ${JSON.stringify(path)};`);
        out.push(
            `        params: ${pathParams.length ? `{ ${pathParams.map((p) => `${key(p.name)}: ${ts(p.schema)}`).join('; ')} }` : 'Record<string, never>'};`,
        );
        out.push(
            `        query: ${query.length ? `{ ${query.map((p) => `${key(p.name)}?: ${ts(p.schema)}`).join('; ')} }` : 'Record<string, never>'};`,
        );
        out.push(`        body: ${body ? ts(body, '        ') : 'undefined'};`);
        out.push(`        response: ${ok ? ts(ok, '        ') : 'unknown'};`);
        out.push(`        auth: ${op.security && op.security.length === 0 ? 'false' : 'true'};`);
        out.push('    };');
    }
}
out.push('}', '', 'export type OperationId = keyof ApiOperations;', '');

const routes = {};
for (const [path, item] of Object.entries(spec.paths)) {
    for (const [method, op] of Object.entries(item))
        routes[op.operationId] = { method: method.toUpperCase(), path, auth: !(op.security && op.security.length === 0) };
}

const outputs = [
    ['docs/api/openapi.json', `${JSON.stringify(spec, null, 2)}\n`],
    ['resources/js/api/schema.d.ts', out.join('\n')],
    [
        'resources/js/api/routes.ts',
        `// Fichier généré par \`npm run api:types\`. Ne pas modifier.\nimport type { OperationId } from './schema';\n\nexport const routes: Record<OperationId, { method: string; path: string; auth: boolean }> = ${JSON.stringify(routes, null, 4)};\n`,
    ],
];

let stale = false;
for (const [file, content] of outputs) {
    let current = '';
    try {
        current = readFileSync(file, 'utf8');
    } catch {
        // fichier absent
    }
    if (check) {
        if (current !== content) {
            console.error(`${file} n'est pas à jour : lancez npm run api:types`);
            stale = true;
        }
    } else {
        writeFileSync(file, content);
        process.stdout.write(`${file} écrit\n`);
    }
}
process.exit(stale ? 1 : 0);
