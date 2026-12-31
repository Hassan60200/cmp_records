import nextCoreWebVitals from "eslint-config-next/core-web-vitals";
import nextTypescript from "eslint-config-next/typescript";

const eslintConfig = [
  ...nextCoreWebVitals,
  ...nextTypescript,
  {
    rules: {
      // Nouvelle règle d'eslint-plugin-react-hooks 7 (apportée par eslint-config-next 16) : elle signale le
      // chargement des données au montage (`useEffect(() => { void refresh() })`) utilisé par les hooks de données.
      // Laissée en avertissement le temps de les refactorer, pour ne pas mêler ce chantier à la montée de version.
      "react-hooks/set-state-in-effect": "warn",
    },
  },
  {
    ignores: ["node_modules/**", ".next/**", "out/**", "build/**", "next-env.d.ts", "test-results/**", "playwright-report/**", "blob-report/**"],
  },
];

export default eslintConfig;
