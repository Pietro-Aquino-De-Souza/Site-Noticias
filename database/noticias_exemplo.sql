-- 20 notícias de EXEMPLO para preencher o site (textos fictícios, escritos só para testar o layout).
-- Não são fatos reais: troque por matérias de verdade antes de colocar o site no ar.
-- Distribuição: Cidades 4, Policial 3, Política 3, Brasil 3, Geral 4, Destaque 3.
-- Para apagar todas depois, rode o bloco DELETE comentado no fim deste arquivo.
USE prtlilhagrande;

INSERT INTO posts (titulo, categoria, autor, resumo, conteudo, criado_em) VALUES

-- ===== CIDADES =====
('Feira do produtor ganha novo espaço coberto no Centro', 'Cidades', 'Redação',
 'Barracas passam a funcionar em área coberta, com mais vagas para agricultores familiares.',
 'A feira do produtor rural de Guaíra passa a funcionar em um novo espaço coberto no Centro a partir deste sábado. A mudança atende a um pedido antigo dos feirantes, que enfrentavam dificuldades nos dias de chuva e de calor forte.

O novo local tem capacidade para 40 barracas, dez a mais do que o endereço anterior. As vagas extras serão destinadas a agricultores familiares que ainda não participavam da feira e que podem se inscrever na Secretaria de Agricultura.

A feira acontece aos sábados, das 6h às 12h, com venda de verduras, frutas, queijos, pães caseiros e artesanato. Os organizadores recomendam que os clientes levem sacolas retornáveis.',
 DATE_SUB(NOW(), INTERVAL 2 HOUR)),

('Bairros da região norte recebem mutirão de limpeza', 'Cidades', 'Redação',
 'Ação recolhe entulho, galhos e objetos que podem acumular água parada.',
 'Equipes de limpeza urbana iniciam nesta semana um mutirão nos bairros da região norte de Guaíra. O trabalho inclui o recolhimento de entulho, galhos, móveis velhos e outros objetos deixados em terrenos e calçadas.

Além de melhorar o aspecto das ruas, a ação faz parte da prevenção contra a dengue, já que muitos desses materiais acumulam água parada e viram criadouros do mosquito.

Os moradores podem colocar os materiais na frente de casa no dia anterior à passagem do caminhão. O cronograma por bairro está disponível nas unidades de saúde e nas redes sociais do município.',
 DATE_SUB(NOW(), INTERVAL 9 HOUR)),

('Orla do lago recebe nova iluminação e pista de caminhada', 'Cidades', 'Redação',
 'Trecho revitalizado deve atrair moradores e turistas para atividades ao ar livre.',
 'Um trecho da orla do lago em Guaíra está recebendo nova iluminação em LED e uma pista de caminhada sinalizada. A obra também prevê bancos, lixeiras e pontos de hidratação ao longo do percurso.

Frequentadores da orla comemoram a melhoria. Muitos moradores usam o espaço no fim da tarde para caminhar, correr e andar de bicicleta, e reclamavam da pouca iluminação depois que escurecia.

A previsão é que o trecho seja liberado por completo nas próximas semanas. Durante a obra, parte da área fica isolada, e os pedestres devem seguir a sinalização.',
 DATE_SUB(NOW(), INTERVAL 30 HOUR)),

('Unidades de saúde terão horário estendido em dias de campanha', 'Cidades', 'Redação',
 'Atendimento até as 20h facilita a vacinação de quem trabalha durante o dia.',
 'As unidades básicas de saúde de Guaíra terão horário estendido até as 20h nos dias de campanha de vacinação. A medida busca alcançar quem trabalha em horário comercial e não consegue ir aos postos durante o dia.

Para ser atendido, basta levar documento com foto, cartão do SUS e a carteira de vacinação, se tiver. Crianças devem estar acompanhadas de um responsável.

A orientação das equipes é que todos confiram se as vacinas estão em dia, principalmente idosos, gestantes e crianças pequenas.',
 DATE_SUB(NOW(), INTERVAL 52 HOUR)),

-- ===== POLICIAL =====
('Polícia apreende carga de cigarros contrabandeados em rodovia', 'Policial', 'Redação',
 'Mercadoria estava escondida sob uma carga de grãos em um caminhão.',
 'Uma carga de cigarros contrabandeados foi apreendida durante uma fiscalização de rotina em uma rodovia da região de Guaíra. Os pacotes estavam escondidos sob uma carga de grãos, em um caminhão que seguia para o interior do estado.

O motorista, de 41 anos, foi detido e levado à delegacia. A carga e o veículo foram encaminhados à Receita Federal, responsável pela destinação da mercadoria.

Segundo os policiais, a região de fronteira exige atenção constante, e as fiscalizações nas rodovias devem continuar nas próximas semanas.',
 DATE_SUB(NOW(), INTERVAL 4 HOUR)),

('Motociclista fica ferido em acidente em cruzamento do Centro', 'Policial', 'Redação',
 'Colisão entre moto e carro aconteceu no fim da tarde; vítima foi levada ao hospital.',
 'Um motociclista de 23 anos ficou ferido em um acidente no fim da tarde desta terça-feira, em um cruzamento do Centro de Guaíra. A moto bateu na lateral de um carro que atravessava a via.

O jovem foi atendido pelo Corpo de Bombeiros e levado ao hospital com ferimentos nas pernas. Ele estava consciente no momento do socorro. A motorista do carro não se feriu.

O trânsito ficou parcialmente interditado por cerca de uma hora. As causas do acidente serão apuradas.',
 DATE_SUB(NOW(), INTERVAL 20 HOUR)),

('Golpe do falso parente: polícia alerta moradores', 'Policial', 'Redação',
 'Criminosos usam foto de familiares em aplicativos de mensagem para pedir dinheiro.',
 'A Polícia Civil alerta os moradores de Guaíra sobre o aumento de casos do golpe do falso parente. Os criminosos criam perfis em aplicativos de mensagem com a foto de um familiar da vítima e dizem que trocaram de número.

Em seguida, pedem dinheiro com urgência, geralmente por Pix, alegando uma conta atrasada ou uma emergência. Nas últimas semanas, ao menos cinco boletins de ocorrência foram registrados na cidade.

A orientação é desconfiar de pedidos de dinheiro por mensagem, ligar para o número antigo do parente antes de qualquer transferência e nunca enviar códigos recebidos por SMS.',
 DATE_SUB(NOW(), INTERVAL 60 HOUR)),

-- ===== POLÍTICA =====
('Câmara aprova projeto que cria programa de hortas comunitárias', 'Política', 'Redação',
 'Terrenos públicos sem uso poderão ser cedidos a moradores para o plantio de alimentos.',
 'A Câmara Municipal de Guaíra aprovou em sessão ordinária um projeto que cria o programa de hortas comunitárias. Pela proposta, terrenos públicos sem uso poderão ser cedidos a grupos de moradores e associações de bairro para o plantio de alimentos.

Os vereadores destacaram que o programa pode ajudar famílias de baixa renda e ainda evitar que esses terrenos acumulem lixo e mato alto.

O projeto segue agora para sanção do Executivo. Depois disso, será publicado um regulamento com as regras para que os grupos interessados se inscrevam.',
 DATE_SUB(NOW(), INTERVAL 6 HOUR)),

('Audiência pública discute orçamento do município para o próximo ano', 'Política', 'Redação',
 'Moradores podem sugerir prioridades para saúde, educação e obras.',
 'Uma audiência pública para discutir o orçamento do município para o próximo ano será realizada na Câmara de Guaíra. O encontro é aberto à população, que pode apresentar sugestões de prioridades para áreas como saúde, educação, infraestrutura e assistência social.

Durante a audiência, técnicos da prefeitura vão apresentar a previsão de receitas e despesas. Em seguida, os participantes poderão fazer perguntas e propostas.

As sugestões serão analisadas pelos vereadores durante a votação da Lei Orçamentária Anual. A audiência também será transmitida pelas redes sociais da Câmara.',
 DATE_SUB(NOW(), INTERVAL 40 HOUR)),

('Vereadores cobram melhorias no transporte escolar rural', 'Política', 'Redação',
 'Pedido aponta estradas ruins e ônibus antigos em linhas do interior.',
 'Vereadores de Guaíra aprovaram um requerimento que pede melhorias no transporte escolar das linhas rurais. O documento aponta trechos de estrada em más condições e ônibus com muitos anos de uso.

Segundo os autores do pedido, pais de alunos relataram atrasos frequentes, principalmente em dias de chuva, quando algumas estradas ficam quase intransitáveis.

O requerimento foi encaminhado às secretarias de Educação e de Obras, que devem responder em até 30 dias com um cronograma de manutenção.',
 DATE_SUB(NOW(), INTERVAL 76 HOUR)),

-- ===== BRASIL =====
('Período de chuvas: Defesa Civil reforça cuidados nas cidades do Sul', 'Brasil', 'Redação',
 'Orientação é evitar áreas alagadas e acompanhar os alertas pelo celular.',
 'Com a chegada do período de chuvas mais intensas, a Defesa Civil reforça as orientações de segurança para os moradores dos estados do Sul do país. A recomendação é evitar atravessar ruas alagadas e não se abrigar debaixo de árvores durante temporais.

Os alertas são enviados gratuitamente por SMS. Para receber, basta cadastrar o CEP da sua cidade pelo número 40199.

Em caso de emergência, a população deve ligar para o 199 (Defesa Civil) ou 193 (Corpo de Bombeiros).',
 DATE_SUB(NOW(), INTERVAL 12 HOUR)),

('Prazo para regularizar o título de eleitor termina em breve', 'Brasil', 'Redação',
 'Quem tem pendências pode resolver a situação pela internet ou no cartório eleitoral.',
 'Eleitores com pendências no título têm um prazo para regularizar a situação junto à Justiça Eleitoral. Quem deixou de votar e não justificou a ausência pode ter o documento cancelado.

Grande parte dos serviços pode ser feita pela internet, no site do Tribunal Superior Eleitoral ou pelo aplicativo e-Título. Também é possível procurar o cartório eleitoral da sua cidade.

Com o título irregular, o cidadão pode ter dificuldades para tirar passaporte, assumir cargo público e fazer matrícula em instituições públicas de ensino.',
 DATE_SUB(NOW(), INTERVAL 48 HOUR)),

('Campanha nacional incentiva doação de sangue antes das festas de fim de ano', 'Brasil', 'Redação',
 'Estoques costumam cair no fim do ano, quando aumentam os acidentes nas estradas.',
 'Hemocentros de todo o país fazem uma campanha para incentivar a doação de sangue antes das festas de fim de ano. Nessa época, os estoques costumam cair, enquanto a procura aumenta por causa dos acidentes nas estradas.

Pode doar quem tem entre 16 e 69 anos, pesa mais de 50 kg e está em boas condições de saúde. Menores de 18 anos precisam de autorização dos responsáveis.

No dia da doação, é importante estar descansado, ter se alimentado e levar um documento oficial com foto.',
 DATE_SUB(NOW(), INTERVAL 90 HOUR)),

-- ===== GERAL =====
('Festival gastronômico reúne pratos com peixes da região', 'Geral', 'Redação',
 'Evento terá cozinheiros locais, música ao vivo e área para crianças.',
 'Guaíra recebe neste fim de semana um festival gastronômico dedicado aos peixes da região. Restaurantes e cozinheiros locais vão preparar pratos com espécies de água doce, como pacu e tilápia.

A programação inclui música ao vivo, feira de artesanato e um espaço com brincadeiras para as crianças. A entrada é gratuita, e os pratos serão vendidos a preços populares.

Os organizadores esperam receber visitantes de cidades vizinhas e do Paraguai, já que o evento acontece perto da ponte que liga os dois países.',
 DATE_SUB(NOW(), INTERVAL 3 HOUR)),

('Biblioteca municipal amplia acervo e abre aos sábados', 'Geral', 'Redação',
 'Novos títulos incluem livros infantis, romances e obras sobre a história da região.',
 'A biblioteca municipal de Guaíra recebeu centenas de novos livros e passa a abrir também aos sábados pela manhã. Entre os títulos estão obras infantis, romances, livros didáticos e publicações sobre a história da região.

O empréstimo é gratuito. Para fazer o cadastro, basta apresentar um documento com foto e um comprovante de endereço. Cada leitor pode levar até três livros por vez.

A biblioteca também vai promover rodas de leitura para crianças uma vez por mês.',
 DATE_SUB(NOW(), INTERVAL 26 HOUR)),

('Previsão indica fim de semana quente e com pancadas de chuva', 'Geral', 'Redação',
 'Temperaturas podem passar dos 35 °C; chuvas devem ser rápidas, à tarde.',
 'O fim de semana deve ser de calor forte no oeste do Paraná, com temperaturas que podem passar dos 35 °C nas horas mais quentes do dia.

Há possibilidade de pancadas de chuva rápidas no fim da tarde, às vezes acompanhadas de vento e raios. Quem for ao lago ou ao rio deve sair da água ao primeiro sinal de trovoada.

A recomendação é beber bastante água, evitar a exposição ao sol entre 10h e 16h e usar protetor solar.',
 DATE_SUB(NOW(), INTERVAL 56 HOUR)),

('Projeto ensina natação gratuita para crianças e adolescentes', 'Geral', 'Redação',
 'Aulas acontecem duas vezes por semana; inscrições são feitas no ginásio municipal.',
 'Um projeto esportivo oferece aulas gratuitas de natação para crianças e adolescentes de 7 a 15 anos em Guaíra. As turmas têm aulas duas vezes por semana, nos períodos da manhã e da tarde.

Além de ensinar a nadar, o projeto trabalha noções de segurança na água, importantes em uma cidade cercada por rio e lago.

As inscrições são feitas no ginásio municipal, com a presença de um responsável. É preciso levar documento da criança, comprovante de matrícula escolar e atestado médico.',
 DATE_SUB(NOW(), INTERVAL 100 HOUR)),

-- ===== DESTAQUE =====
('Turismo: temporada de pesca movimenta hotéis e restaurantes', 'Destaque', 'Redação',
 'Pescadores de vários estados chegam à cidade e aquecem o comércio local.',
 'A temporada de pesca esportiva está movimentando o turismo em Guaíra. Pescadores de vários estados chegam à cidade em busca de espécies como o dourado e o tucunaré, e hotéis e pousadas registram boa ocupação nos fins de semana.

O movimento também beneficia restaurantes, lojas de material de pesca, guias e donos de barcos. Para muitos comerciantes, esta é a melhor época do ano.

Os pescadores devem respeitar as regras de tamanho mínimo e de cota de captura, além de ter a licença de pesca em dia.',
 DATE_SUB(NOW(), INTERVAL 1 HOUR)),

('Escola de Guaíra é premiada em olimpíada de matemática', 'Destaque', 'Redação',
 'Alunos da rede pública conquistaram medalhas e menções honrosas.',
 'Estudantes de uma escola pública de Guaíra conquistaram medalhas e menções honrosas em uma olimpíada de matemática. O resultado foi comemorado por professores, alunos e famílias.

Segundo a direção, os alunos participaram de aulas de reforço no contraturno durante vários meses, com exercícios de raciocínio lógico e provas de anos anteriores.

Os medalhistas serão homenageados em uma cerimônia na escola. A equipe já se prepara para a próxima edição.',
 DATE_SUB(NOW(), INTERVAL 15 HOUR)),

('Natal iluminado: praça central recebe decoração e programação especial', 'Destaque', 'Redação',
 'Acendimento das luzes terá coral, apresentação de dança e chegada do Papai Noel.',
 'A praça central de Guaíra vai receber a decoração de Natal e uma programação especial durante todo o mês de dezembro. O acendimento das luzes contará com apresentação de coral, grupos de dança e a chegada do Papai Noel.

Durante as semanas seguintes, a praça terá feira de artesanato, food trucks e apresentações culturais nos fins de semana.

A expectativa é que a programação movimente o comércio do Centro, que terá horário estendido no período das festas.',
 DATE_SUB(NOW(), INTERVAL 70 HOUR));

-- ===== Para APAGAR as 20 notícias de exemplo, tire os dois traços do início das linhas abaixo e rode: =====
-- DELETE FROM posts WHERE titulo IN (
--  'Feira do produtor ganha novo espaço coberto no Centro','Bairros da região norte recebem mutirão de limpeza',
--  'Orla do lago recebe nova iluminação e pista de caminhada','Unidades de saúde terão horário estendido em dias de campanha',
--  'Polícia apreende carga de cigarros contrabandeados em rodovia','Motociclista fica ferido em acidente em cruzamento do Centro',
--  'Golpe do falso parente: polícia alerta moradores','Câmara aprova projeto que cria programa de hortas comunitárias',
--  'Audiência pública discute orçamento do município para o próximo ano','Vereadores cobram melhorias no transporte escolar rural',
--  'Período de chuvas: Defesa Civil reforça cuidados nas cidades do Sul','Prazo para regularizar o título de eleitor termina em breve',
--  'Campanha nacional incentiva doação de sangue antes das festas de fim de ano','Festival gastronômico reúne pratos com peixes da região',
--  'Biblioteca municipal amplia acervo e abre aos sábados','Previsão indica fim de semana quente e com pancadas de chuva',
--  'Projeto ensina natação gratuita para crianças e adolescentes','Turismo: temporada de pesca movimenta hotéis e restaurantes',
--  'Escola de Guaíra é premiada em olimpíada de matemática','Natal iluminado: praça central recebe decoração e programação especial');
