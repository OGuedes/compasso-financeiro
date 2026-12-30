/*
 * Termos de uso e política de privacidade (T-101).
 * RASCUNHO: revisar com advogado antes do lançamento e preencher os campos entre [colchetes].
 * Ao mudar o texto, suba `terms_version` em api/config/legal.php: todos aceitam de novo (D29).
 */
export const LEGAL_VERSION = '2026-12-30'

const CONTROLLER = '[NOME OU RAZÃO SOCIAL], [CPF OU CNPJ]'
const CONTACT = '[E-MAIL DE CONTATO PARA PRIVACIDADE]'

export function DraftBanner() {
  return <p className="legal-draft">Rascunho para revisão jurídica. Campos entre colchetes ainda serão preenchidos.</p>
}

export function TermsText() {
  return (
    <>
      <h1>Termos de uso</h1>
      <p className="legal-meta">Versão {LEGAL_VERSION}</p>
      <DraftBanner />

      <h2>1. O que é o Compasso</h2>
      <p>O Compasso é uma ferramenta para organizar finanças pessoais e do MEI, em perfis separados: planejamento do mês, gastos, compras, dívidas, informações para o Imposto de Renda, faturamento e DAS do MEI e guarda de comprovantes. O serviço é oferecido por {CONTROLLER}.</p>

      <h2>2. O que o Compasso não é</h2>
      <p>O Compasso não é banco, corretora, contador nem consultoria financeira, fiscal ou jurídica. Estimativas como a DAS do MEI e o uso do limite anual usam valores públicos cadastrados no app e podem estar desatualizados: a guia oficial sai no PGMEI e a declaração oficial é feita nos sistemas da Receita Federal. Confira sempre antes de pagar ou declarar.</p>

      <h2>3. Sua conta</h2>
      <ul>
        <li>Você precisa informar dados verdadeiros e manter seu e-mail atualizado.</li>
        <li>A verificação em duas etapas (2FA) é obrigatória. Guarde os códigos de recuperação em lugar seguro.</li>
        <li>Você responde pelo que for feito com a sua conta. Se suspeitar de acesso indevido, encerre as sessões e troque a senha.</li>
      </ul>

      <h2>4. Seus dados são seus</h2>
      <p>Você pode baixar todos os seus dados e excluir a sua conta a qualquer momento, em Configurações. O tratamento dos dados está descrito na <a href="#/privacidade">política de privacidade</a>.</p>

      <h2>5. Uso proibido</h2>
      <p>Não é permitido usar o Compasso para atividades ilegais, tentar acessar dados de outras pessoas, sobrecarregar o serviço ou contornar as proteções de segurança. Nesses casos a conta pode ser bloqueada.</p>

      <h2>6. Administração do serviço</h2>
      <p>O administrador do Compasso pode bloquear contas, encerrar sessões e redefinir o 2FA a pedido do titular ou por segurança. Para suporte ou segurança, também pode consultar os dados de uma conta, somente para leitura, informando o motivo. Cada acesso fica registrado.</p>

      <h2>7. Disponibilidade</h2>
      <p>O serviço pode passar por manutenção, mudanças ou interrupções. Mantenha cópias dos seus comprovantes importantes; a exportação de dados ajuda nisso.</p>

      <h2>8. Mudanças nestes termos</h2>
      <p>Quando estes termos ou a política de privacidade mudarem, avisaremos no app e pediremos um novo aceite antes de você continuar usando. Sem o aceite, você ainda pode baixar seus dados ou excluir a conta.</p>

      <h2>9. Contato e foro</h2>
      <p>Dúvidas: {CONTACT}. Fica eleito o foro da comarca de [CIDADE/UF], salvo regra legal que garanta ao consumidor o foro do seu domicílio.</p>
    </>
  )
}

export function PrivacyText() {
  return (
    <>
      <h1>Política de privacidade</h1>
      <p className="legal-meta">Versão {LEGAL_VERSION}</p>
      <DraftBanner />

      <h2>1. Quem cuida dos seus dados</h2>
      <p>O controlador dos dados é {CONTROLLER}. Contato para assuntos de privacidade e para exercer seus direitos: {CONTACT}.</p>

      <h2>2. Quais dados tratamos</h2>
      <ul>
        <li><strong>Conta:</strong> nome, e-mail, senha (guardada só como hash, que não pode ser revertido) e configuração do 2FA.</li>
        <li><strong>Perfis:</strong> nome do perfil, CPF ou CNPJ e atividade do MEI. CPF e CNPJ ficam criptografados.</li>
        <li><strong>Finanças que você lança:</strong> rendas, gastos, compras, metas, dívidas, faturamento, DAS, bens e dedutíveis do IR e extratos que você importa. Campos sensíveis do IR ficam criptografados.</li>
        <li><strong>Comprovantes:</strong> arquivos que você envia.</li>
        <li><strong>Segurança:</strong> registro de acessos (data, ação, IP e navegador), sessões e aparelhos confiáveis.</li>
      </ul>
      <p>Não usamos cookies de rastreamento nem publicidade. O app guarda no seu navegador apenas a sessão e as suas preferências de aparência.</p>

      <h2>3. Para que usamos</h2>
      <ul>
        <li>Prestar o serviço que você pediu (execução de contrato, LGPD art. 7º, V).</li>
        <li>Proteger a sua conta e o serviço, com registro de acessos e prevenção de fraude (legítimo interesse, art. 7º, IX).</li>
        <li>Enviar e-mails necessários, como verificação de conta e avisos de segurança.</li>
      </ul>
      <p>Não vendemos seus dados e não os usamos para propaganda.</p>

      <h2>4. Com quem compartilhamos</h2>
      <p>Apenas com fornecedores necessários para o funcionamento, como hospedagem e envio de e-mail, sob dever de confidencialidade: [LISTAR FORNECEDORES NO LANÇAMENTO]. Também quando houver obrigação legal ou ordem judicial.</p>

      <h2>5. Acesso do administrador</h2>
      <p>O administrador do serviço pode consultar os dados de uma conta, somente para leitura, para suporte ou segurança. Cada consulta exige um motivo e fica registrada com data e hora. A conta do administrador usa 2FA obrigatório.</p>

      <h2>6. Por quanto tempo guardamos</h2>
      <ul>
        <li>Enquanto a sua conta existir.</li>
        <li>Ao pedir a exclusão, a conta fica congelada por 30 dias (você pode desistir entrando de novo). Depois disso, a conta, os perfis, os lançamentos e os arquivos são apagados de vez.</li>
        <li>O registro de acessos é mantido sem identificar você: dono, IP e navegador são apagados.</li>
      </ul>

      <h2>7. Seus direitos (LGPD, art. 18)</h2>
      <ul>
        <li><strong>Acesso e portabilidade:</strong> baixe todos os seus dados em Configurações → Privacidade e dados.</li>
        <li><strong>Correção:</strong> edite seus dados direto no app.</li>
        <li><strong>Exclusão:</strong> peça em Configurações → Privacidade e dados.</li>
        <li><strong>Informação e revogação:</strong> escreva para {CONTACT}.</li>
      </ul>
      <p>Você também pode reclamar à Autoridade Nacional de Proteção de Dados (ANPD).</p>

      <h2>8. Segurança</h2>
      <p>Usamos verificação em duas etapas obrigatória, criptografia de campos sensíveis, conexão segura (HTTPS em produção), separação dos dados por perfil e registro de acessos. Nenhum sistema é infalível: se houver um incidente que possa trazer risco a você, avisaremos.</p>

      <h2>9. Mudanças nesta política</h2>
      <p>Avisaremos no app e pediremos um novo aceite antes de você continuar usando.</p>
    </>
  )
}
