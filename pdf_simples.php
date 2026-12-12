<?php
class PdfSimples
{
    const LARGURA = 595.28;
    const ALTURA  = 841.89;
    const MARGEM  = 50;

    private $paginas = [];
    private $atual   = '';
    private $y       = 0;

    private static $larguras = [
        ' ' => 278, '!' => 278, '"' => 355, '#' => 556, '$' => 556, '%' => 889, '&' => 667, "'" => 191,
        '(' => 333, ')' => 333, '*' => 389, '+' => 584, ',' => 278, '-' => 333, '.' => 278, '/' => 278,
        '0' => 556, '1' => 556, '2' => 556, '3' => 556, '4' => 556, '5' => 556, '6' => 556, '7' => 556,
        '8' => 556, '9' => 556, ':' => 278, ';' => 278, '<' => 584, '=' => 584, '>' => 584, '?' => 556,
        '@' => 1015, 'A' => 667, 'B' => 667, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778,
        'H' => 722, 'I' => 278, 'J' => 500, 'K' => 667, 'L' => 556, 'M' => 833, 'N' => 722, 'O' => 778,
        'P' => 667, 'Q' => 778, 'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944,
        'X' => 667, 'Y' => 667, 'Z' => 611, '[' => 278, '\\' => 278, ']' => 278, '^' => 469, '_' => 556,
        '`' => 333, 'a' => 556, 'b' => 556, 'c' => 500, 'd' => 556, 'e' => 556, 'f' => 278, 'g' => 556,
        'h' => 556, 'i' => 222, 'j' => 222, 'k' => 500, 'l' => 222, 'm' => 833, 'n' => 556, 'o' => 556,
        'p' => 556, 'q' => 556, 'r' => 333, 's' => 500, 't' => 278, 'u' => 556, 'v' => 500, 'w' => 722,
        'x' => 500, 'y' => 500, 'z' => 500, '{' => 334, '|' => 260, '}' => 334, '~' => 584,
    ];

    public function __construct()
    {
        $this->novaPagina();
    }

    private function novaPagina()
    {
        if ($this->atual !== '') {
            $this->paginas[] = $this->atual;
        }
        $this->atual = '';
        $this->y = self::ALTURA - self::MARGEM;
    }

    private function reservar($altura)
    {
        if ($this->y - $altura < self::MARGEM + 20) {
            $this->novaPagina();
        }
    }

    private function converter($texto)
    {
        $texto = str_replace(["\r", "\t"], ['', ' '], (string) $texto);
        $convertido = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $texto);
        return $convertido === false ? $texto : $convertido;
    }

    private function escapar($texto)
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texto);
    }

    private function larguraTexto($texto, $tamanho, $negrito = false)
    {
        $total = 0;
        $n = strlen($texto);
        for ($i = 0; $i < $n; $i++) {
            $total += self::$larguras[$texto[$i]] ?? 600;
        }
        $fator = $negrito ? 1.07 : 1.0;
        return $total * $tamanho / 1000 * $fator;
    }

    private function quebrarLinhas($texto, $tamanho, $largura, $negrito = false)
    {
        $linhas = [];

        foreach (explode("\n", $texto) as $paragrafo) {
            $palavras = explode(' ', $paragrafo);
            $linha = '';

            foreach ($palavras as $palavra) {
                $teste = $linha === '' ? $palavra : $linha . ' ' . $palavra;

                if ($this->larguraTexto($teste, $tamanho, $negrito) <= $largura) {
                    $linha = $teste;
                    continue;
                }

                if ($linha !== '') {
                    $linhas[] = $linha;
                }

                while ($this->larguraTexto($palavra, $tamanho, $negrito) > $largura) {
                    $corte = 1;
                    while ($corte < strlen($palavra)
                        && $this->larguraTexto(substr($palavra, 0, $corte + 1), $tamanho, $negrito) <= $largura) {
                        $corte++;
                    }
                    $linhas[] = substr($palavra, 0, $corte);
                    $palavra  = substr($palavra, $corte);
                }
                $linha = $palavra;
            }
            $linhas[] = $linha;
        }

        return $linhas;
    }

    private function escrever($x, $y, $texto, $tamanho, $negrito = false, $cor = '0 g')
    {
        $fonte = $negrito ? 'F2' : 'F1';
        $this->atual .= sprintf(
            "%s BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n",
            $cor, $fonte, $tamanho, $x, $y, $this->escapar($texto)
        );
    }

    public function cabecalho($sistema, $titulo)
    {
        $altura = 54;
        $topo = self::ALTURA - self::MARGEM + 10;

        $this->atual .= sprintf(
            "0.043 0.325 0.580 rg %.2F %.2F %.2F %.2F re f\n",
            self::MARGEM, $topo - $altura, self::LARGURA - 2 * self::MARGEM, $altura
        );

        $this->escrever(self::MARGEM + 12, $topo - 24, $this->converter($sistema), 16, true, '1 g');
        $this->escrever(self::MARGEM + 12, $topo - 42, $this->converter($titulo), 11, false, '1 g');

        $this->y = $topo - $altura - 20;
    }

    public function secao($titulo)
    {
        $this->reservar(40);
        $this->y -= 6;
        $this->escrever(self::MARGEM, $this->y, $this->converter($titulo), 12, true, '0.043 0.325 0.580 rg');
        $this->y -= 5;
        $this->atual .= sprintf(
            "0.043 0.325 0.580 RG 0.8 w %.2F %.2F m %.2F %.2F l S\n",
            self::MARGEM, $this->y, self::LARGURA - self::MARGEM, $this->y
        );
        $this->y -= 13;
    }

    public function campo($rotulo, $valor)
    {
        $tamanho       = 10;
        $alturaLinha   = 12.5;
        $larguraRotulo = 150;
        $larguraValor  = self::LARGURA - 2 * self::MARGEM - $larguraRotulo;

        $valor  = trim((string) $valor) === '' ? '-' : $valor;
        $linhas = $this->quebrarLinhas($this->converter($valor), $tamanho, $larguraValor);

        $this->reservar($alturaLinha);
        $this->escrever(self::MARGEM, $this->y, $this->converter($rotulo), $tamanho, true);

        foreach ($linhas as $i => $linha) {
            if ($i > 0) {
                $this->y -= $alturaLinha;
                $this->reservar($alturaLinha);
            }
            $this->escrever(self::MARGEM + $larguraRotulo, $this->y, $linha, $tamanho);
        }

        $this->y -= $alturaLinha + 2.5;
    }

    public function paragrafo($texto, $tamanho = 9)
    {
        $alturaLinha = $tamanho + 3;
        $linhas = $this->quebrarLinhas($this->converter($texto), $tamanho, self::LARGURA - 2 * self::MARGEM);

        foreach ($linhas as $linha) {
            $this->reservar($alturaLinha);
            $this->escrever(self::MARGEM, $this->y, $linha, $tamanho, false, '0.3 g');
            $this->y -= $alturaLinha;
        }
    }

    public function assinatura($nome, $descricao)
    {
        $this->reservar(65);
        $this->y -= 35;

        $largura = 260;
        $x = (self::LARGURA - $largura) / 2;
        $this->atual .= sprintf("0 G 0.5 w %.2F %.2F m %.2F %.2F l S\n", $x, $this->y, $x + $largura, $this->y);

        foreach ([[$nome, true], [$descricao, false]] as $item) {
            $this->y -= 13;
            $texto = $this->converter($item[0]);
            $xTexto = (self::LARGURA - $this->larguraTexto($texto, 10, $item[1])) / 2;
            $this->escrever($xTexto, $this->y, $texto, 10, $item[1]);
        }
        $this->y -= 10;
    }

    public function gerar($rodape = '')
    {
        $this->paginas[] = $this->atual;
        $total = count($this->paginas);

        foreach ($this->paginas as $i => $conteudo) {
            $texto = $this->converter($rodape . '   Página ' . ($i + 1) . ' de ' . $total);
            $this->atual = '';
            $this->escrever(self::MARGEM, 30, $texto, 8, false, '0.4 g');
            $this->paginas[$i] = $conteudo . $this->atual;
        }

        $objetos = [];
        $objetos[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objetos[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objetos[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $filhos = [];
        $numero = 5;
        foreach ($this->paginas as $conteudo) {
            $objetos[$numero] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::LARGURA, self::ALTURA, $numero + 1
            );
            $objetos[$numero + 1] = '<< /Length ' . strlen($conteudo) . " >>\nstream\n" . $conteudo . "\nendstream";
            $filhos[] = $numero . ' 0 R';
            $numero += 2;
        }
        $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $filhos) . '] /Count ' . $total . ' >>';
        ksort($objetos);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $posicoes = [];
        foreach ($objetos as $id => $objeto) {
            $posicoes[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objeto . "\nendobj\n";
        }

        $inicioXref = strlen($pdf);
        $pdf .= "xref\n0 " . ($numero) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id < $numero; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $posicoes[$id]);
        }
        $pdf .= "trailer\n<< /Size " . $numero . " /Root 1 0 R >>\nstartxref\n" . $inicioXref . "\n%%EOF";

        return $pdf;
    }
}
